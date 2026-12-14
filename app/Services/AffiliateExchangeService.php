<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use App\Models\Platform;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Picks which partner exchanges to feature in <x-affiliate-cta> for a given
 * coin. The featured-exchange pool is tiny (a handful of rows at most) and
 * changes rarely, so it's cached whole — see config/affiliate_cta.php for
 * the TTL — and the per-coin eligibility filter (Platform::isAvailableForCoin())
 * runs in PHP against that cached list, never a query per page view.
 */
class AffiliateExchangeService
{
    // Public: App\Models\Platform::booted() forgets this same key on every
    // save/delete so an admin edit (priority, status, rank, denylist)
    // takes effect within one request, not after cache_ttl expires.
    public const CACHE_KEY = 'affiliate_cta_exchanges';

    /** @return Collection<int, Platform> Up to config('affiliate_cta.limit') platforms, in priority order. */
    public function topExchangesFor(Cryptocurrency $coin): Collection
    {
        return $this->featuredExchanges()
            ->filter(fn (Platform $platform) => $platform->isAvailableForCoin($coin))
            ->take((int) config('affiliate_cta.limit', 3))
            ->values();
    }

    /** @return Collection<int, Platform> */
    private function featuredExchanges(): Collection
    {
        // Cache the plain array, never the Eloquent rows themselves — the
        // file cache driver's unserialize() can hand back an incomplete
        // App\Models\Platform object depending on autoload timing (same
        // reason CryptoController caches (array) $coin, not $coin — see
        // that comment for the full explanation).
        $rows = Cache::remember(
            self::CACHE_KEY,
            (int) config('affiliate_cta.cache_ttl', 600),
            fn () => Platform::query()->featuredForCoinCta()->get()->toArray()
        );

        return collect($rows)->map(fn (array $row) => (new Platform)->forceFill($row));
    }
}
