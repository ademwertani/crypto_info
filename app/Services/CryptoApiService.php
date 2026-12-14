<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The one place that talks to CoinGecko. Failures are logged and shown in
 * /admin by IntegrationMonitor; callers get an empty array.
 */
class CryptoApiService
{
    private const MAX_ATTEMPTS = 3;

    // CoinGecko counts calls per minute, so one minute is always enough.
    private const MAX_WAIT_SECONDS = 65;

    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.coingecko.url', 'https://api.coingecko.com/api/v3');
    }

    /**
     * Fetch the top $perPage coins for a given $page from CoinGecko.
     *
     * CoinGecko free-tier endpoint:
     *   GET /coins/markets?vs_currency=usd&order=market_cap_desc
     *                     &per_page=250&page=1&price_change_percentage=1h,24h,7d
     *
     * Sample item structure returned:
     * {
     *   "id": "bitcoin",
     *   "symbol": "btc",
     *   "name": "Bitcoin",
     *   "image": "https://…/bitcoin.png",
     *   "current_price": 67000,
     *   "market_cap": 1320000000000,
     *   "market_cap_rank": 1,
     *   "fully_diluted_valuation": 1400000000000,
     *   "total_volume": 30000000000,
     *   "high_24h": 68000,
     *   "low_24h": 65000,
     *   "price_change_percentage_1h_in_currency": 0.12,
     *   "price_change_percentage_24h_in_currency": -1.5,
     *   "price_change_percentage_7d_in_currency": 4.3,
     *   "circulating_supply": 19700000,
     *   "total_supply": 21000000,
     *   "max_supply": 21000000,
     *   "ath": 73750,
     *   "ath_change_percentage": -9.12,
     *   "ath_date": "2024-03-14T07:10:36.635Z",
     *   "atl": 67.81,
     *   "atl_change_percentage": 98700,
     *   "atl_date": "2013-07-06T00:00:00.000Z"
     * }
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchMarkets(int $page = 1, int $perPage = 250): array
    {
        return $this->get('/coins/markets', [
            'vs_currency' => 'usd',
            'order' => 'market_cap_desc',
            'per_page' => $perPage,
            'page' => $page,
            'price_change_percentage' => '1h,24h,7d',
            'sparkline' => 'true',
        ]);
    }

    /**
     * Fetch extended detail for a single coin (description, links, etc.).
     *
     * @return array<string, mixed>
     */
    public function fetchCoinDetail(string $id): array
    {
        return $this->get("/coins/{$id}", [
            'localization' => 'false',
            'tickers' => 'false',
            'market_data' => 'false',
            'community_data' => 'false',
            'developer_data' => 'false',
        ]);
    }

    /**
     * Figures for the whole market.
     *
     * @param  bool  $patient  False when a visitor is waiting for the page.
     * @return array<string, mixed>
     */
    public function fetchGlobal(bool $patient = true): array
    {
        return (array) ($this->get('/global', patient: $patient)['data'] ?? []);
    }

    /**
     * @param  array<string, string|int>  $query
     * @param  bool  $patient  Retry, and wait when CoinGecko asks to slow down.
     * @return array<int|string, mixed> Empty when the call failed.
     */
    private function get(string $path, array $query = [], bool $patient = true): array
    {
        $key = config('services.coingecko.api_key');

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withUserAgent('CryptoInfo/1.0')
                ->withHeaders(filled($key) ? ['x-cg-demo-api-key' => $key] : [])
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout($patient ? 20 : 6)
                ->retry(
                    $patient ? self::MAX_ATTEMPTS : 1,
                    fn (int $attempt, Throwable $e): int => $this->retryDelayMs($attempt, $e),
                    fn (Throwable $e): bool => $this->isTransient($e),
                )
                ->get($path, $query)
                ->throw();
        } catch (ConnectionException $e) {
            return $this->failed('Could not connect to CoinGecko: '.$e->getMessage());
        } catch (RequestException $e) {
            return $this->failed($this->explain($e->response));
        }

        $data = $response->json();

        if (! is_array($data) || $data === []) {
            return $this->failed('CoinGecko answered without any data.');
        }

        IntegrationMonitor::success('coingecko');

        return $data;
    }

    private function isTransient(Throwable $e): bool
    {
        return $e instanceof ConnectionException || ($e instanceof RequestException && (
            $e->response->status() >= 500
            || ($e->response->status() === 429 && $this->retryAfter($e->response) <= self::MAX_WAIT_SECONDS)
        ));
    }

    private function retryDelayMs(int $attempt, Throwable $e): int
    {
        return $e instanceof RequestException && $e->response->status() === 429
            ? ($this->retryAfter($e->response) + 1) * 1000
            : 1500 * $attempt;
    }

    private function retryAfter(Response $response): int
    {
        $header = $response->header('retry-after');

        return is_numeric($header) ? (int) ceil((float) $header) : 30;
    }

    private function explain(Response $response): string
    {
        $details = $response->json('status.error_message') ?? $response->json('error');
        $message = "CoinGecko answered {$response->status()}".(is_string($details) ? ": {$details}" : '.');

        return match ($response->status()) {
            429 => $message.' Too many requests: a free demo key in COINGECKO_API_KEY raises the limit.',
            401, 403 => $message.' Check COINGECKO_API_KEY.',
            default => $message,
        };
    }

    /** @return array{} */
    private function failed(string $message): array
    {
        IntegrationMonitor::failure('coingecko', $message);

        return [];
    }
}
