<?php

namespace App\Services;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Fetches global crypto market data:
 * - CoinGecko /global : total market cap, BTC/ETH dominance, volume
 * - Alternative.me Fear & Greed Index (free, no auth)
 *
 * The price sync refreshes both every 10 minutes, so pages normally never
 * wait for either API. When one is down, the last known figures stay up for
 * a day; after that they are missing (0 or null), never invented — views
 * show a dash.
 */
class GlobalMarketService
{
    // A little over the 10 minutes between two syncs.
    private const FRESH_SECONDS = 900;

    private const KEEP_SECONDS = 86400;

    // While an API is down, one page view per minute tries it again.
    private const RETRY_SECONDS = 60;

    private const NO_MARKET_DATA = [
        'total_market_cap' => 0.0,
        'total_volume_24h' => 0.0,
        'btc_dominance' => 0.0,
        'eth_dominance' => 0.0,
        'active_cryptocurrencies' => 0,
        'markets' => 0,
        'market_cap_change_24h' => 0.0,
    ];

    private const NO_SENTIMENT_DATA = [
        'fng_value' => null,
        'fng_classification' => null,
        'fng_timestamp' => null,
        'fng_updated_at' => null,
    ];

    public function __construct(private CryptoApiService $coinGecko) {}

    /** @return array<string, mixed> */
    public function getGlobalStats(): array
    {
        return [
            ...$this->figures('market_figures', fn (): ?array => $this->fetchGeckoGlobal(patient: false), self::NO_MARKET_DATA),
            ...$this->getFearGreed(),
        ];
    }

    /** @return array{fng_value: ?int, fng_classification: ?string, fng_timestamp: ?int, fng_updated_at: ?string} */
    public function getFearGreed(): array
    {
        return $this->figures('market_sentiment', fn (): ?array => $this->readFearGreed(patient: false), self::NO_SENTIMENT_DATA);
    }

    /** Called by app:fetch-crypto-data. */
    public function refresh(): void
    {
        foreach ([
            'market_figures' => $this->fetchGeckoGlobal(patient: true),
            'market_sentiment' => $this->readFearGreed(),
        ] as $key => $figures) {
            if ($figures !== null) {
                $this->store($key, $figures);
            }
        }

        // The ticker at the top of every page keeps its own copy.
        Cache::forget('global_ticker_stats');
    }

    /**
     * @param  Closure(): ?array<string, mixed>  $fetch
     * @param  array<string, mixed>  $none
     * @return array<string, mixed>
     */
    private function figures(string $key, Closure $fetch, array $none): array
    {
        if (is_array($cached = Cache::get($key))) {
            return $cached;
        }

        if (($fetched = $fetch()) !== null) {
            $this->store($key, $fetched);

            return $fetched;
        }

        $fallback = Cache::get($key.':last') ?? $none;
        Cache::put($key, $fallback, self::RETRY_SECONDS);

        return $fallback;
    }

    /** @param array<string, mixed> $figures */
    private function store(string $key, array $figures): void
    {
        Cache::put($key, $figures, self::FRESH_SECONDS);
        Cache::put($key.':last', $figures, self::KEEP_SECONDS);
    }

    /** @return array<string, mixed>|null */
    private function fetchGeckoGlobal(bool $patient): ?array
    {
        $data = $this->coinGecko->fetchGlobal($patient);

        if (empty($data['total_market_cap']['usd'])) {
            return null;
        }

        return [
            'total_market_cap' => (float) $data['total_market_cap']['usd'],
            'total_volume_24h' => (float) ($data['total_volume']['usd'] ?? 0),
            'btc_dominance' => round((float) ($data['market_cap_percentage']['btc'] ?? 0), 1),
            'eth_dominance' => round((float) ($data['market_cap_percentage']['eth'] ?? 0), 1),
            'active_cryptocurrencies' => (int) ($data['active_cryptocurrencies'] ?? 0),
            'markets' => (int) ($data['markets'] ?? 0),
            'market_cap_change_24h' => round((float) ($data['market_cap_change_percentage_24h_usd'] ?? 0), 2),
        ];
    }

    /**
     * Asks Alternative.me now. Pages use getFearGreed() instead.
     *
     * @return array{fng_value: int, fng_classification: string, fng_timestamp: ?int, fng_updated_at: ?string}|null
     */
    public function readFearGreed(bool $patient = true): ?array
    {
        try {
            $response = Http::withUserAgent('CryptoInfo/1.0')
                ->connectTimeout(5)
                ->timeout($patient ? 15 : 6)
                ->retry($patient ? 3 : 1, 1500, throw: false)
                ->get('https://api.alternative.me/fng/?limit=1');
        } catch (ConnectionException $e) {
            IntegrationMonitor::failure('alternative-me', 'Could not connect to Alternative.me: '.$e->getMessage());

            return null;
        }

        $reading = $response->json('data.0');

        if (! $response->ok() || ! is_numeric($reading['value'] ?? null)) {
            IntegrationMonitor::failure('alternative-me', "Alternative.me answered {$response->status()} without an index value.");

            return null;
        }

        IntegrationMonitor::success('alternative-me');

        $value = (int) $reading['value'];
        $timestamp = isset($reading['timestamp']) ? (int) $reading['timestamp'] : null;

        return [
            'fng_value' => $value,
            'fng_classification' => $reading['value_classification'] ?? self::fngLabel($value),
            'fng_timestamp' => $timestamp,
            'fng_updated_at' => $timestamp ? date('Y-m-d H:i:s', $timestamp) : null,
        ];
    }

    /** Determine label color for F&G index */
    public static function fngColor(?int $value): string
    {
        return match (true) {
            $value === null => 'text-slate-500',
            $value <= 24 => 'text-red-500',
            $value <= 44 => 'text-orange-400',
            $value <= 55 => 'text-yellow-400',
            $value <= 74 => 'text-emerald-400',
            default => 'text-emerald-500',
        };
    }

    public static function fngLabel(int $value): string
    {
        return match (true) {
            $value <= 24 => 'Extreme Fear',
            $value <= 44 => 'Fear',
            $value <= 55 => 'Neutral',
            $value <= 74 => 'Greed',
            default => 'Extreme Greed',
        };
    }
}
