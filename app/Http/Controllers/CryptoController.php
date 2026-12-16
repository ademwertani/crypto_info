<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Cryptocurrency;
use App\Models\MoneyPage;
use App\Models\NewsPost;
use App\Models\Watchlist;
use App\Services\CoinExplanationService;
use App\Services\GlobalMarketService;
use App\Services\SeoService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CryptoController extends Controller
{
    // Was 100 — halved for Core Web Vitals: each row is its own reactive
    // Alpine component (see priceRow() in crypto/index.blade.php), and
    // Lighthouse traces showed tens of seconds of cumulative Style &
    // Layout work on the homepage at 100 rows. 50 keeps the page useful
    // (all coins are still reachable via pagination) while roughly halving
    // the DOM/reactivity cost of the first paint.
    private const PER_PAGE = 50;

    private const CACHE_TTL = 300;

    public function index(Request $request, GlobalMarketService $gms): View
    {
        $page = max(1, (int) $request->query('page', 1));
        $search = (string) $request->query('search', '');

        if (! Schema::hasTable('cryptocurrencies')) {
            $cryptos = new LengthAwarePaginator(
                collect(),
                0,
                self::PER_PAGE,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            return view('crypto.index', [
                'cryptos' => $cryptos,
                'search' => $search,
                'seo' => SeoService::forHome(),
                'stats' => [],
                'homeSections' => [],
                'watchlistedIds' => [],
            ]);
        }

        if ($search !== '') {
            $cryptos = $this->paginateQuery($search, $page);
            $seo = SeoService::forHome();
            $stats = [];
            $homeSections = [];
            $watchlistedIds = $this->watchlistedIdsFor($request, $cryptos->pluck('id'));

            return view('crypto.index', compact('cryptos', 'search', 'seo', 'stats', 'homeSections', 'watchlistedIds'));
        }

        $total = Cache::remember('crypto_total_count', self::CACHE_TTL, function () {
            return (int) DB::table('cryptocurrencies')->where('is_active', true)->count();
        });

        $rows = Cache::remember("crypto_page_{$page}_items", self::CACHE_TTL, function () use ($page) {
            return DB::table('cryptocurrencies')
                ->select([
                    'id',
                    'name',
                    'symbol',
                    'slug',
                    'image_url',
                    'current_price',
                    'market_cap',
                    'market_cap_rank',
                    'total_volume',
                    'price_change_percentage_1h_in_currency',
                    'price_change_percentage_24h_in_currency',
                    'price_change_percentage_7d_in_currency',
                    'sparkline_7d',
                ])
                ->where('is_active', true)
                ->orderBy('market_cap_rank')
                ->orderBy('id')
                ->forPage($page, self::PER_PAGE)
                ->get()
                ->map(fn ($item) => (array) $item)
                ->all();
        });

        $items = collect($rows)->map(function (array|object $row) {
            return (new Cryptocurrency)->forceFill((array) $row);
        });

        $cryptos = new LengthAwarePaginator(
            $items, $total, self::PER_PAGE, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $seo = SeoService::forHome($page === 1 ? $items->take(10) : null);
        $stats = ($page === 1) ? $gms->getGlobalStats() : [];
        $homeSections = ($page === 1) ? $this->homeSections() : [];
        $watchlistedIds = $this->watchlistedIdsFor($request, $items->pluck('id'));

        return view('crypto.index', compact('cryptos', 'search', 'seo', 'stats', 'homeSections', 'watchlistedIds'));
    }

    /**
     * Today's News / Trending / Editor's Picks strips shown under the price
     * table on page 1 of the homepage only (same gate as $stats above).
     * Each list is its own short-TTL cache, minimal columns — same pattern
     * as GlobalMarketService/the crypto_page_* caches above, so this never
     * adds a synchronous query per homepage view once warm.
     *
     * @return array{todayNews: Collection, trendingNews: Collection, editorsPicks: Collection}
     */
    private function homeSections(): array
    {
        if (! Schema::hasTable('news_posts')) {
            return ['todayNews' => collect(), 'trendingNews' => collect(), 'editorsPicks' => collect()];
        }

        $todayNews = $this->cachedModels(NewsPost::class, 'home_today_news', fn () => NewsPost::query()
            ->published()
            ->publishedToday()
            ->latest('published_at')
            ->limit(4)
            ->get(['id', 'title', 'slug', 'excerpt', 'category', 'published_at'])
        );

        // Falls back to the latest posts overall so the section is never
        // empty on a slow news day — still genuinely "recent", just not
        // literally from today.
        if ($todayNews->isEmpty()) {
            $todayNews = $this->cachedModels(NewsPost::class, 'home_latest_news', fn () => NewsPost::query()
                ->published()
                ->latest('published_at')
                ->limit(4)
                ->get(['id', 'title', 'slug', 'excerpt', 'category', 'published_at'])
            );
        }

        $trendingNews = $this->cachedModels(NewsPost::class, 'home_trending_news', fn () => NewsPost::query()
            ->published()
            ->where('published_at', '>=', now()->subDays(7))
            ->orderByDesc('views_count')
            ->limit(4)
            ->get(['id', 'title', 'slug', 'category', 'published_at', 'views_count'])
        );

        // No with('category') here on purpose — a cached, forceFill()'d
        // Article never has the relation populated in ->relations (that
        // only happens via a real hydrate()), so eager-loading it would be
        // silently thrown away anyway. blog.show()'s $article->category
        // access below lazy-loads instead, which is fine at 3 rows.
        $editorsPicks = Schema::hasTable('articles')
            ? $this->cachedModels(Article::class, 'home_editors_picks', fn () => Article::query()
                ->published()
                ->latest('published_at')
                ->limit(3)
                ->get(['id', 'title', 'slug', 'excerpt', 'cover_image_url', 'article_category_id', 'published_at'])
            )
            : collect();

        return compact('todayNews', 'trendingNews', 'editorsPicks');
    }

    /**
     * Cache::remember() for a small Eloquent result set — caches a plain
     * array, never the Collection/Model instances themselves. Caching
     * Eloquent objects directly can come back from unserialize() as an
     * "incomplete object" depending on autoload timing (the exact failure
     * this app hit in production) — same reason crypto_detail_{slug} above
     * and ClusterSiloService::pages() both round-trip through forceFill()
     * instead of caching hydrated models.
     *
     * @param  class-string<Model>  $model
     * @return Collection<int, Model>
     */
    private function cachedModels(string $model, string $key, \Closure $query): Collection
    {
        $rows = Cache::remember($key, self::CACHE_TTL, fn () => $query()->toArray());

        return collect($rows)->map(fn (array $row) => (new $model)->forceFill($row));
    }

    /**
     * The paginated coin list is cached and shared across every visitor, so
     * per-member watchlist state can never be baked into it — it's fetched
     * separately here, once per page load (not once per row), and skipped
     * entirely for guests.
     *
     * @return array<int, int>
     */
    private function watchlistedIdsFor(Request $request, iterable $coinIds): array
    {
        $member = $request->user('member');

        if (! $member) {
            return [];
        }

        return Watchlist::where('member_id', $member->id)
            ->whereIn('crypto_id', collect($coinIds)->all())
            ->pluck('crypto_id')
            ->all();
    }

    public function show(Request $request, string $slug, CoinExplanationService $explanations): View
    {
        if (! Schema::hasTable('cryptocurrencies')) {
            abort(404);
        }

        $row = Cache::remember("crypto_detail_{$slug}", self::CACHE_TTL, function () use ($slug) {
            $coin = DB::table('cryptocurrencies')
                ->select([
                    'id',
                    'name',
                    'symbol',
                    'slug',
                    'image_url',
                    'current_price',
                    'market_cap',
                    'market_cap_rank',
                    'fully_diluted_valuation',
                    'total_volume',
                    'high_24h',
                    'low_24h',
                    'price_change_percentage_1h_in_currency',
                    'price_change_percentage_24h_in_currency',
                    'price_change_percentage_7d_in_currency',
                    'circulating_supply',
                    'total_supply',
                    'max_supply',
                    'ath',
                    'ath_change_percentage',
                    'ath_date',
                    'atl',
                    'atl_change_percentage',
                    'atl_date',
                    'description',
                    'sparkline_7d',
                    'views_count',
                    'is_active',
                    'updated_at',
                ])
                ->where('slug', $slug)
                ->first();

            if (! $coin) {
                abort(404);
            }

            return (array) $coin;
        });

        $crypto = (new Cryptocurrency)->forceFill($row);

        DB::table('cryptocurrencies')->where('slug', $slug)->increment('views_count');

        // Never calls an AI here. Without a stored explanation the page asks
        // the API for one once it has loaded (see crypto/show.blade.php), so
        // visitors don't wait and crawlers don't start paid calls.
        $aiExplanation = $explanations->current($crypto);
        $requestExplanation = ! $aiExplanation && $explanations->canGenerate($crypto);

        // Cache the plain array, never the Eloquent instance itself — the
        // file cache driver's unserialize() can hand back an incomplete
        // App\Models\MoneyPage object depending on autoload timing (same
        // reason crypto_detail_{slug} below caches (array) $coin, not $coin).
        $buyGuideRow = Cache::remember("crypto_buy_guide_{$slug}", self::CACHE_TTL, function () use ($crypto) {
            $guide = MoneyPage::query()
                ->published()
                ->where('type', 'buy_asset')
                ->whereJsonContains('related_coin_ids', (int) $crypto->id)
                ->first(['h1', 'slug']);

            return $guide?->toArray();
        });

        $buyGuide = $buyGuideRow ? (object) $buyGuideRow : null;

        // Every crypto page links to a handful of its closest neighbors by
        // market cap rank — genuinely relevant ("similar size to Bitcoin"
        // is a real reason to compare two coins), and it's the only thing
        // that gives all 250 crypto pages mutual internal links regardless
        // of whether any money page/article happens to mention them. Single
        // query, cached like crypto_detail_* above.
        $relatedCoins = Cache::remember("crypto_related_{$slug}", self::CACHE_TTL, function () use ($crypto) {
            if (! $crypto->market_cap_rank) {
                return [];
            }

            // market_cap_rank is unsignedInteger — plain `market_cap_rank -
            // ?` goes negative for any row ranked below the target (e.g.
            // rank 1 minus a target rank of 2), and MySQL's strict mode
            // (default since 5.7) throws "BIGINT UNSIGNED value is out of
            // range" instead of wrapping, unlike sqlite (no unsigned types,
            // so this was invisible in tests/dev). CAST to SIGNED first so
            // the subtraction can go negative before ABS() fixes the sign.
            $rankDiff = DB::getDriverName() === 'sqlite'
                ? 'ABS(market_cap_rank - ?)'
                : 'ABS(CAST(market_cap_rank AS SIGNED) - ?)';

            return DB::table('cryptocurrencies')
                ->select(['name', 'symbol', 'slug', 'image_url', 'market_cap_rank', 'current_price'])
                ->where('id', '!=', $crypto->id)
                ->where('is_active', true)
                ->whereNotNull('market_cap_rank')
                ->orderByRaw($rankDiff, [(int) $crypto->market_cap_rank])
                ->limit(6)
                ->get()
                ->map(fn ($r) => (array) $r)
                ->all();
        });
        $relatedCoins = collect($relatedCoins)->map(fn (array $r) => (new Cryptocurrency)->forceFill($r));

        $seo = SeoService::forCoin($crypto);
        $isFavorited = ! empty($this->watchlistedIdsFor($request, [$crypto->id]));

        return view('crypto.show', compact('crypto', 'seo', 'aiExplanation', 'requestExplanation', 'buyGuide', 'relatedCoins', 'isFavorited'));
    }

    private function paginateQuery(string $search, int $page): LengthAwarePaginator
    {
        return Cryptocurrency::query()
            ->select([
                'id',
                'name',
                'symbol',
                'slug',
                'image_url',
                'current_price',
                'market_cap',
                'market_cap_rank',
                'total_volume',
                'price_change_percentage_1h_in_currency',
                'price_change_percentage_24h_in_currency',
                'price_change_percentage_7d_in_currency',
                'sparkline_7d',
            ])
            ->active()
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('symbol', 'like', "%{$search}%");
            })
            ->orderBy('market_cap_rank')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['*'], 'page', $page)
            ->withQueryString();
    }
}
