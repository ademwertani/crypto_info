<?php

namespace App\Console\Commands;

use App\Services\CryptoApiService;
use App\Services\CryptoBroadcastService;
use App\Services\GlobalMarketService;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

#[Signature('app:fetch-crypto-data')]
#[Description('Fetch top-250 cryptocurrency market data from CoinGecko and persist to DB')]
class FetchCryptoData extends Command
{
    // Below this, the answer was incomplete: update what came, but don't
    // conclude that the missing coins left the top 250.
    private const FULL_SYNC = 200;

    public function handle(CryptoApiService $api, CryptoBroadcastService $broadcaster, GlobalMarketService $market): int
    {
        $this->info('Fetching crypto market data from CoinGecko…');

        $coins = $api->fetchMarkets(page: 1, perPage: 250);

        // Independent of the coins: one may fail without the other.
        $market->refresh();

        if (empty($coins)) {
            $this->error('No data returned — check logs for API errors.');
            ScheduledTaskMonitor::describe('app:fetch-crypto-data', 'CoinGecko sent no prices. The site keeps showing the previous ones.');

            return self::FAILURE;
        }

        $this->info(sprintf('Received %d coins. Upserting into DB…', count($coins)));

        $records = $this->records($coins);
        $saved = $this->save($records);

        if ($saved === []) {
            $this->error('None of the coins could be saved — see the log.');
            ScheduledTaskMonitor::describe('app:fetch-crypto-data', 'None of the '.count($coins).' coins received could be saved. See storage/logs.');

            return self::FAILURE;
        }

        $left = $this->deactivateMissing($saved);
        $this->forgetCachedLists();
        $this->broadcast($broadcaster);

        $message = 'Updated '.count($saved).' coins.'
            .($left > 0 ? " {$left} left the top 250." : '')
            .(count($saved) < count($coins) ? ' '.(count($coins) - count($saved)).' could not be read or saved, see the log.' : '');

        $this->info($message);
        ScheduledTaskMonitor::describe('app:fetch-crypto-data', $message);

        return self::SUCCESS;
    }

    /**
     * @param  array<int, mixed>  $coins
     * @return array<int, array<string, mixed>>
     */
    private function records(array $coins): array
    {
        $now = now();
        $records = [];

        foreach ($coins as $coin) {
            // Without these two there is neither a page nor anything to show on it.
            if (! is_array($coin) || blank($coin['id'] ?? null) || blank($coin['name'] ?? null)) {
                continue;
            }

            // Keyed by slug: the same coin twice in one answer is one row.
            $records[$coin['id']] = [
                'name' => Str::limit((string) $coin['name'], 188),
                'symbol' => mb_substr(strtoupper((string) ($coin['symbol'] ?? '')), 0, 20),
                'slug' => $coin['id'],
                'image_url' => $this->imageUrl($coin['image'] ?? null),
                'current_price' => $this->number($coin, 'current_price'),
                'market_cap' => $this->number($coin, 'market_cap'),
                'market_cap_rank' => $this->number($coin, 'market_cap_rank'),
                'is_active' => true,
                'fully_diluted_valuation' => $this->number($coin, 'fully_diluted_valuation'),
                'total_volume' => $this->number($coin, 'total_volume'),
                'high_24h' => $this->number($coin, 'high_24h'),
                'low_24h' => $this->number($coin, 'low_24h'),
                'price_change_percentage_1h_in_currency' => $this->number($coin, 'price_change_percentage_1h_in_currency'),
                'price_change_percentage_24h_in_currency' => $this->number($coin, 'price_change_percentage_24h_in_currency'),
                'price_change_percentage_7d_in_currency' => $this->number($coin, 'price_change_percentage_7d_in_currency'),
                'circulating_supply' => $this->number($coin, 'circulating_supply'),
                'total_supply' => $this->number($coin, 'total_supply'),
                'max_supply' => $this->number($coin, 'max_supply'),
                'ath' => $this->number($coin, 'ath'),
                'ath_change_percentage' => $this->number($coin, 'ath_change_percentage'),
                'ath_date' => $this->date($coin['ath_date'] ?? null),
                'atl' => $this->number($coin, 'atl'),
                'atl_change_percentage' => $this->number($coin, 'atl_change_percentage'),
                'atl_date' => $this->date($coin['atl_date'] ?? null),
                'sparkline_7d' => isset($coin['sparkline_in_7d']['price'])
                    ? json_encode(array_values(array_filter(array_map('floatval', (array) $coin['sparkline_in_7d']['price']), 'is_finite')))
                    : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return array_values($records);
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, string> Slugs of the coins that were saved.
     */
    private function save(array $records): array
    {
        $saved = [];
        $refused = [];

        foreach (array_chunk($records, 50) as $chunk) {
            try {
                $this->upsert($chunk);
                $saved = [...$saved, ...array_column($chunk, 'slug')];
            } catch (QueryException) {
                // One value the database refuses: don't lose the other 49.
                foreach ($chunk as $record) {
                    try {
                        $this->upsert([$record]);
                        $saved[] = $record['slug'];
                    } catch (QueryException $e) {
                        $refused[$record['slug']] = $e->getPrevious()?->getMessage() ?? $e->getMessage();
                    }
                }
            }
        }

        // One line per run, also when the database itself is down.
        if ($refused !== []) {
            Log::error('Price sync: '.count($refused).' coins could not be saved.', [
                'coins' => array_slice(array_keys($refused), 0, 10),
                'first_error' => Str::limit(reset($refused), 300),
            ]);
        }

        return $saved;
    }

    /** @param array<int, array<string, mixed>> $records */
    private function upsert(array $records): void
    {
        DB::table('cryptocurrencies')->upsert(
            $records,
            ['slug'],
            // created_at belongs to the first time the coin was seen.
            array_values(array_diff(array_keys($records[0]), ['slug', 'created_at']))
        );
    }

    /**
     * Their rank and price stop being updated, so they no longer belong in
     * the lists: 52 of them once shared ranks with the current coins.
     *
     * @param  array<int, string>  $saved
     */
    private function deactivateMissing(array $saved): int
    {
        if (count($saved) < self::FULL_SYNC) {
            return 0;
        }

        return DB::table('cryptocurrencies')
            ->where('is_active', true)
            ->whereNotIn('slug', $saved)
            ->update(['is_active' => false]);
    }

    private function forgetCachedLists(): void
    {
        $pages = (int) ceil(DB::table('cryptocurrencies')->count() / 50);

        foreach ([
            'crypto_total_count',
            ...array_map(fn (int $page): string => "crypto_page_{$page}_items", range(1, max(1, $pages))),
            'crypto_gainers', 'crypto_losers', 'crypto_trending', 'crypto_top10', 'crypto_top20',
        ] as $key) {
            Cache::forget($key);
        }
    }

    /** Live prices via WebSocket. Optional: pages also work from the database. */
    private function broadcast(CryptoBroadcastService $broadcaster): void
    {
        // "null" and "log" mean that no WebSocket server is running.
        if (in_array(config('broadcasting.default'), [null, 'null', 'log'], true)) {
            return;
        }

        try {
            $broadcaster->broadcastPrices();
            $this->info('Prices broadcast to WebSocket clients.');
        } catch (\Throwable $e) {
            // What follows is the signed request URL: nothing for a log file.
            $this->warn('Broadcast skipped: '.Str::before($e->getMessage(), ' (see '));
        }
    }

    /** @param array<string, mixed> $coin */
    private function number(array $coin, string $key): int|float|null
    {
        $value = $coin[$key] ?? null;

        return is_numeric($value) && is_finite((float) $value) ? $value + 0 : null;
    }

    private function date(mixed $value): ?string
    {
        $time = is_string($value) ? strtotime($value) : false;

        return $time === false ? null : date('Y-m-d H:i:s', $time);
    }

    /** A coin without a logo comes with a bare file name instead of a URL. */
    private function imageUrl(mixed $value): ?string
    {
        return is_string($value) && str_starts_with($value, 'https://') && strlen($value) <= 191 ? $value : null;
    }
}
