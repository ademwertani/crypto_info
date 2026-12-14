<?php

namespace App\Services;

use App\Models\MoneyPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Reads the "silo" a MoneyPage belongs to: every published page sharing its
 * `cluster` + `locale`, with the cluster's pillar (if any) sorted first.
 * Backs both <x-related-content> and `seo:internal-links` so the two never
 * disagree about what a cluster contains.
 *
 * Cached per cluster+locale (same 10 min TTL / Cache::remember pattern as
 * SeoAuditor::cached() and GlobalMarketService) so rendering the component
 * on every money page never re-queries per request. See
 * App\Models\MoneyPage::booted() for cache invalidation on save/delete —
 * the cache key format there MUST match cacheKey() below.
 */
class ClusterSiloService
{
    private const CACHE_TTL = 600;

    // Keeps a satellite (non-pillar) page's automatic block at or under the
    // ~15 contextual-link budget: 1 pillar + 6 satellites + 4 coins + 3
    // comparisons = 14. The pillar page's hub list is the deliberate
    // exception (it links every satellite — see linkTargetsFor()).
    public const MAX_SATELLITES = 6;

    public static function cacheKey(string $cluster, string $locale): string
    {
        return "silo_cluster_{$locale}_{$cluster}";
    }

    /**
     * @return Collection<int, MoneyPage> Lightweight (unhydrated body) rows,
     *                                    pillar first, then most recently published.
     */
    public function pages(string $cluster, string $locale): Collection
    {
        if ($cluster === '') {
            return collect();
        }

        // Cache the plain array, never the Eloquent rows themselves — the
        // file cache driver's unserialize() can hand back an incomplete
        // App\Models\MoneyPage object depending on autoload timing (same
        // reason CryptoController caches (array) $coin, not $coin).
        $rows = Cache::remember(
            self::cacheKey($cluster, $locale),
            self::CACHE_TTL,
            fn () => MoneyPage::query()
                ->published()
                ->where('cluster', $cluster)
                ->where('locale', $locale)
                ->orderByDesc('is_pillar')
                ->orderByDesc('published_at')
                ->get(['id', 'slug', 'h1', 'type', 'is_pillar'])
                ->toArray()
        );

        return collect($rows)->map(fn (array $row) => (new MoneyPage)->forceFill($row));
    }

    public function pillar(string $cluster, string $locale): ?MoneyPage
    {
        return $this->pages($cluster, $locale)->firstWhere('is_pillar', true);
    }

    /** Every published cluster page except the pillar and $excludeId. */
    public function satellites(string $cluster, string $locale, ?int $excludeId = null): Collection
    {
        return $this->pages($cluster, $locale)
            ->reject(fn (MoneyPage $p) => $p->is_pillar || $p->id === $excludeId)
            ->values();
    }

    /**
     * The exact set of pillar/satellite links $page's automatic silo block
     * renders — the single source of truth shared by <x-related-content>
     * (what to show) and InternalLinkAuditor (what to count as a real
     * internal link when hunting for orphan pages).
     *
     * @return array{isPillar: bool, pillar: ?MoneyPage, satellites: Collection<int, MoneyPage>}
     */
    public function linkTargetsFor(MoneyPage $page): array
    {
        $isPillar = (bool) $page->is_pillar;
        $pillar = $isPillar ? null : $this->pillar($page->cluster, $page->locale);

        $clusterSatellites = $this->satellites($page->cluster, $page->locale, $page->id)
            // Never link to the pillar again from inside the satellite
            // list — it already gets its own dedicated link/hub block.
            ->when($pillar, fn (Collection $c) => $c->reject(fn (MoneyPage $p) => $p->id === $pillar->id));

        if ($isPillar) {
            $satellites = $clusterSatellites->values();
        } else {
            // Editor-pinned pages (any cluster — see
            // MoneyPage::pinnedRelatedPages()) always show first; the rest
            // of the budget is filled automatically from this page's own
            // cluster, skipping anything already pinned.
            $pinned = $page->pinnedRelatedPages();

            $satellites = ($pinned->isEmpty()
                ? $clusterSatellites
                : $pinned->concat($clusterSatellites->reject(fn (MoneyPage $p) => $pinned->contains('id', $p->id)))
            )->take(self::MAX_SATELLITES)->values();
        }

        return ['isPillar' => $isPillar, 'pillar' => $pillar, 'satellites' => $satellites];
    }
}
