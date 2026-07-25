<?php

namespace App\Console\Commands;

use App\Models\Cryptocurrency;
use App\Services\CoinImageCacheService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

#[Signature('images:warm-coin-cache {--limit=}')]
#[Description('Pre-fetch and convert coin logos to self-hosted WebP thumbnails — run ahead of time so no page render ever waits on CoinGecko')]
class WarmCoinImageCache extends Command
{
    public function handle(CoinImageCacheService $cache): int
    {
        $query = Cryptocurrency::query()->whereNotNull('image_url')->orderBy('market_cap_rank');

        if ($limit = (int) $this->option('limit')) {
            $query->limit($limit);
        }

        $coins = $query->get(['id', 'slug', 'image_url']);

        if ($coins->isEmpty()) {
            $this->warn('No cryptocurrencies with an image_url found.');

            return self::SUCCESS;
        }

        $warmed = 0;
        $failed = 0;

        $bar = $this->output->createProgressBar($coins->count());
        $bar->start();

        foreach ($coins as $coin) {
            $ok = $cache->warm($coin);
            $ok ? $warmed++ : $failed++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // So the new files are visible immediately, not after the 5 min
        // TTL on CoinImageCacheService's cached directory listing.
        Cache::forget(CoinImageCacheService::WARMED_SET_CACHE_KEY);

        $this->info("Warmed: {$warmed}  Failed: {$failed}  (of {$coins->count()} coins)");

        return self::SUCCESS;
    }
}
