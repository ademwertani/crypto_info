<?php

namespace App\View\Components;

use App\Models\MoneyPage;
use App\Services\ClusterSiloService;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Automatic internal-linking block for money pages: link to the cluster's
 * pillar (or, on the pillar itself, a "hub" list of every satellite), a
 * handful of sibling pages in the same cluster, a few related coin pages,
 * and a few coin-vs-coin comparison pages built from those same coins.
 *
 * Everything here is a plain crawlable <a href>, no JS. Cluster membership
 * comes from ClusterSiloService, which caches the whole cluster's page list
 * per cluster+locale — this component never issues its own N+1 query per
 * page, only the one (cached) lookup plus MoneyPage::relatedCoins(), which
 * is already a single batched query.
 */
class RelatedContent extends Component
{
    // See ClusterSiloService::MAX_SATELLITES for why a satellite page's
    // automatic block stays at or under the ~15 contextual-link budget:
    // 1 pillar + 6 satellites + 4 coins + 3 comparisons = 14. The pillar
    // page's hub list is the deliberate exception — it links every
    // satellite (item 4 of the spec).
    private const MAX_COINS = 4;

    private const MAX_COMPARISONS = 3;

    public bool $isPillar;

    /** @var Collection<int, MoneyPage> */
    public Collection $satellites;

    public ?MoneyPage $pillar;

    /** @var Collection<int, object{id:int,name:string,slug:string,symbol:string,image_url:?string}> */
    public Collection $relatedCoins;

    /** @var Collection<int, array{a: object, b: object}> */
    public Collection $comparisons;

    public function __construct(ClusterSiloService $silo, public MoneyPage $page)
    {
        $targets = $silo->linkTargetsFor($page);

        $this->isPillar = $targets['isPillar'];
        $this->pillar = $targets['pillar'];
        $this->satellites = $targets['satellites'];

        $this->relatedCoins = $page->relatedCoins()->take(self::MAX_COINS)->values();
        $this->comparisons = $this->buildComparisons($this->relatedCoins);
    }

    /**
     * Pairwise combinations of the same related coins already loaded above
     * — zero extra queries. crypto.compare accepts any two valid coin
     * slugs on demand (no pre-existing "comparison" row required), so this
     * is always a resolvable, crawlable link.
     */
    private function buildComparisons(Collection $coins): Collection
    {
        $pairs = collect();

        foreach ($coins as $i => $a) {
            foreach ($coins->slice($i + 1) as $b) {
                $pairs->push(['a' => $a, 'b' => $b]);
            }
        }

        return $pairs->take(self::MAX_COMPARISONS)->values();
    }

    public function render(): View
    {
        return view('components.related-content');
    }
}
