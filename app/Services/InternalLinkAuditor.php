<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Cryptocurrency;
use App\Models\MoneyPage;
use App\Models\NewsPost;
use App\Services\Support\InternalLinkParser;
use Illuminate\Support\Collection;

/**
 * Builds a site-wide graph of *contextual* internal links (editorial body
 * links, the automatic money-page silo, and the few other hand-written
 * cross-links this app renders — see buildEdges()) and reports which
 * indexable pages receive zero of them.
 *
 * Deliberately ignores index/listing pages (guides/blog/news index,
 * pagination, sitemap.xml): every published page is trivially reachable
 * from there, which would make "orphan" meaningless. What SEO silos
 * actually care about is content-to-content link equity — the same thing
 * <x-related-content> and body copy are meant to provide — so that's the
 * only kind of link counted here.
 *
 * No HTTP round-trips: same "read the DB, replicate the controller/view
 * logic in PHP" approach as SeoAuditor.
 */
class InternalLinkAuditor
{
    private const CHUNK_SIZE = 200;

    // Mirrors App\View\Components\RelatedContent::MAX_COINS — the related
    // coin chips a money page renders are also a real contextual link.
    private const MONEY_PAGE_MAX_COINS = 4;

    public function __construct(private readonly ClusterSiloService $silo) {}

    /**
     * @return array{orphans: Collection, nodes: Collection, stats: array}
     */
    public function run(): array
    {
        $nodes = $this->loadNodes();
        $incoming = $nodes->mapWithKeys(fn (array $n) => [$n['key'] => 0])->all();

        foreach ($this->buildEdges() as [$from, $to]) {
            // Self-links and links to unknown/unpublished targets don't
            // count — see the "évite les liens circulaires inutiles" brief.
            if ($to !== $from && array_key_exists($to, $incoming)) {
                $incoming[$to]++;
            }
        }

        $pages = $nodes->map(fn (array $n) => $n + ['incoming' => $incoming[$n['key']]]);
        $orphans = $pages->filter(fn (array $n) => $n['incoming'] === 0)->values();

        return [
            'nodes' => $pages,
            'orphans' => $orphans,
            'stats' => [
                'total' => $pages->count(),
                'orphans' => $orphans->count(),
                'by_type' => $pages->groupBy('type')->map(fn (Collection $g, string $type) => [
                    'type' => $type,
                    'count' => $g->count(),
                    'orphans' => $g->filter(fn (array $n) => $n['incoming'] === 0)->count(),
                ])->values()->all(),
            ],
        ];
    }

    /** @return Collection<int, array{key: string, type: string, label: string, url: string}> */
    private function loadNodes(): Collection
    {
        $nodes = collect();

        Cryptocurrency::query()->chunk(self::CHUNK_SIZE, function (Collection $rows) use ($nodes) {
            foreach ($rows as $row) {
                $nodes->push(['key' => "crypto:{$row->slug}", 'type' => 'crypto', 'label' => (string) $row->name, 'url' => route('crypto.show', $row->slug)]);
            }
        });

        MoneyPage::query()->published()->chunk(self::CHUNK_SIZE, function (Collection $rows) use ($nodes) {
            foreach ($rows as $row) {
                $nodes->push(['key' => "guides:{$row->slug}", 'type' => 'money_page', 'label' => (string) $row->h1, 'url' => route('guides.show', $row->slug)]);
            }
        });

        Article::query()->published()->chunk(self::CHUNK_SIZE, function (Collection $rows) use ($nodes) {
            foreach ($rows as $row) {
                $nodes->push(['key' => "blog:{$row->slug}", 'type' => 'article', 'label' => (string) $row->title, 'url' => route('blog.show', $row->slug)]);
            }
        });

        NewsPost::query()->published()->chunk(self::CHUNK_SIZE, function (Collection $rows) use ($nodes) {
            foreach ($rows as $row) {
                $nodes->push(['key' => "news:{$row->slug}", 'type' => 'news_post', 'label' => (string) $row->title, 'url' => route('news.show', $row->slug)]);
            }
        });

        return $nodes;
    }

    /** @return iterable<int, array{0: string, 1: string}> [from, to] node-key pairs */
    private function buildEdges(): iterable
    {
        yield from $this->moneyPageEdges();
        yield from $this->articleEdges();
        yield from $this->newsPostEdges();
        yield from $this->cryptoNeighborEdges();
        yield from $this->buyGuideEdges();
    }

    /** @return iterable<int, array{0: string, 1: string}> */
    private function moneyPageEdges(): iterable
    {
        foreach (MoneyPage::query()->published()->get() as $page) {
            $from = "guides:{$page->slug}";

            // Editorial links written directly into the body/intro copy.
            foreach (InternalLinkParser::extractInternalTargets((string) $page->intro_html.(string) $page->body_html) as [$type, $slug]) {
                yield [$from, "{$type}:{$slug}"];
            }

            // The automatic silo block — same computation <x-related-content>
            // renders, so a page only counts as "linked" here if a real
            // visitor (and crawler) would actually see the link.
            $targets = $this->silo->linkTargetsFor($page);

            if ($targets['pillar']) {
                yield [$from, "guides:{$targets['pillar']->slug}"];
            }

            foreach ($targets['satellites'] as $satellite) {
                yield [$from, "guides:{$satellite->slug}"];
            }

            foreach ($page->relatedCoins()->take(self::MONEY_PAGE_MAX_COINS) as $coin) {
                yield [$from, "crypto:{$coin->slug}"];
            }
        }
    }

    /** @return iterable<int, array{0: string, 1: string}> */
    private function articleEdges(): iterable
    {
        foreach (Article::query()->published()->get() as $article) {
            $from = "blog:{$article->slug}";

            foreach (InternalLinkParser::extractInternalTargets(implode('', (array) ($article->sections ?? []))) as [$type, $slug]) {
                yield [$from, "{$type}:{$slug}"];
            }

            foreach ($this->relatedArticleSlugs($article) as $slug) {
                yield [$from, "blog:{$slug}"];
            }

            foreach ((array) ($article->related_coin_slugs ?? []) as $slug) {
                yield [$from, "crypto:{$slug}"];
            }
        }
    }

    /**
     * Mirrors ArticleController::relatedArticles(): same-category articles
     * first, padded with the latest others when there aren't 3 in-category
     * — covers uncategorized articles too.
     *
     * @return Collection<int, string>
     */
    private function relatedArticleSlugs(Article $article): Collection
    {
        $related = Article::query()
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->article_category_id, fn ($q) => $q->where('article_category_id', $article->article_category_id))
            ->latest('published_at')
            ->limit(3)
            ->pluck('slug', 'id');

        if ($related->count() >= 3) {
            return $related->values();
        }

        $padding = Article::query()
            ->published()
            ->whereNotIn('id', $related->keys()->push($article->id))
            ->latest('published_at')
            ->limit(3 - $related->count())
            ->pluck('slug');

        return $related->values()->concat($padding);
    }

    /** @return iterable<int, array{0: string, 1: string}> */
    private function newsPostEdges(): iterable
    {
        foreach (NewsPost::query()->published()->get() as $post) {
            $from = "news:{$post->slug}";

            foreach (InternalLinkParser::extractInternalTargets((string) $post->content) as [$type, $slug]) {
                yield [$from, "{$type}:{$slug}"];
            }

            // Mirrors NewsController::show()'s $recent query: latest 3
            // other published news posts, rendered in every news post's
            // "Recent News" sidebar (resources/views/news/show.blade.php).
            $recent = NewsPost::query()
                ->published()
                ->where('id', '!=', $post->id)
                ->latest('published_at')
                ->limit(3)
                ->pluck('slug');

            foreach ($recent as $slug) {
                yield [$from, "news:{$slug}"];
            }
        }
    }

    /**
     * Mirrors CryptoController::show()'s $relatedCoins query: every crypto
     * page links to its 6 closest neighbors by market cap rank. Symmetric
     * by construction (A's neighbor set and B's neighbor set overlap
     * heavily when ranks are close), which is exactly what gives every
     * crypto page a real shot at an inbound link regardless of whether any
     * guide/article mentions it.
     *
     * @return iterable<int, array{0: string, 1: string}>
     */
    private function cryptoNeighborEdges(): iterable
    {
        $rankedCoins = Cryptocurrency::query()->whereNotNull('market_cap_rank')->get(['slug', 'market_cap_rank', 'is_active'])->values();
        $linkable = $rankedCoins->where('is_active', true);

        foreach ($rankedCoins as $coin) {
            $rank = (int) $coin->market_cap_rank;
            $neighbors = $linkable
                ->reject(fn ($c) => $c->slug === $coin->slug)
                ->sortBy(fn ($c) => abs((int) $c->market_cap_rank - $rank))
                ->take(6);

            foreach ($neighbors as $neighbor) {
                yield ["crypto:{$coin->slug}", "crypto:{$neighbor->slug}"];
            }
        }
    }

    /**
     * Mirrors CryptoController::show()'s $buyGuide lookup: the coin detail
     * page links to the first published buy_asset guide that lists it in
     * related_coin_ids. One batched id=>slug lookup for every referenced
     * coin, not a query per guide per coin.
     *
     * @return iterable<int, array{0: string, 1: string}>
     */
    private function buyGuideEdges(): iterable
    {
        $buyGuides = MoneyPage::query()->published()->where('type', 'buy_asset')->get(['slug', 'related_coin_ids']);

        $coinSlugsById = Cryptocurrency::query()
            ->whereIn('id', $buyGuides->flatMap(fn (MoneyPage $g) => (array) ($g->related_coin_ids ?? []))->unique())
            ->pluck('slug', 'id');

        foreach ($buyGuides as $guide) {
            foreach ((array) ($guide->related_coin_ids ?? []) as $coinId) {
                if ($coinSlugsById->has($coinId)) {
                    yield ["crypto:{$coinSlugsById[$coinId]}", "guides:{$guide->slug}"];
                }
            }
        }
    }
}
