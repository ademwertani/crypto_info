<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\NewsPost;
use App\Services\SeoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NewsController extends Controller
{
    private const PER_PAGE = 9;

    private const HEADLINES = 15;

    public function index(): View
    {
        $search = trim((string) request()->query('search', ''));

        $query = NewsPost::query()->published()->latest('published_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        $news = $query->paginate(self::PER_PAGE)->withQueryString();
        $headlines = $news->onFirstPage() ? $this->headlines($search) : collect();
        $seo = SeoService::forNewsIndex();

        return view('news.index', compact('news', 'headlines', 'search', 'seo'));
    }

    /** Only today's published posts, newest first — the live "what's new right now" feed. */
    public function today(): View
    {
        $news = NewsPost::query()
            ->published()
            ->publishedToday()
            ->latest('published_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $headlines = $news->onFirstPage()
            ? $this->headlines()->filter(fn (News $item): bool => $item->published_at->isToday())
            : collect();

        $seo = SeoService::forNewsToday();

        return view('news.today', compact('news', 'headlines', 'seo'));
    }

    /**
     * Imported items we have no article for, as links to the publisher —
     * what keeps /news current between two runs of news:generate, and when
     * the AI behind it is down.
     *
     * @return Collection<int, News>
     */
    private function headlines(string $search = ''): Collection
    {
        return News::query()
            ->headlines()
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->limit(self::HEADLINES)
            ->get(['id', 'title', 'url', 'source', 'published_at']);
    }

    /** Everything except today, filterable by category/month/year — the long-tail history. */
    public function archive(): View
    {
        $category = trim((string) request()->query('category', ''));
        $month = (int) request()->query('month', 0);
        $year = (int) request()->query('year', 0);

        $query = NewsPost::query()->published()->publishedBeforeToday();

        if ($category !== '' && in_array($category, NewsPost::CATEGORIES, true)) {
            $query->where('category', $category);
        }

        if ($year > 0) {
            $query->whereYear('published_at', $year);
        }

        if ($month > 0 && $month <= 12) {
            $query->whereMonth('published_at', $month);
        }

        $news = $query->latest('published_at')->paginate(self::PER_PAGE)->withQueryString();

        // Years with at least one published (non-today) post — populates
        // the year filter without ever offering an empty result set.
        // YEAR() is MySQL-only; sqlite (the local dev default — see
        // CLAUDE.md §1) needs strftime() instead, same driver-branch
        // pattern as the cryptocurrencies fulltext index.
        $yearExpr = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', published_at) AS INTEGER)"
            : 'YEAR(published_at)';

        $years = NewsPost::query()
            ->published()
            ->publishedBeforeToday()
            ->selectRaw("DISTINCT {$yearExpr} as year")
            ->orderByDesc('year')
            ->pluck('year');

        $seo = SeoService::forNewsArchive();

        return view('news.archive', [
            'news' => $news,
            'years' => $years,
            'category' => $category,
            'month' => $month,
            'year' => $year,
            'seo' => $seo,
        ]);
    }

    public function show(NewsPost $news): View
    {
        abort_unless(
            $news->status === 'published' && $news->published_at?->lessThanOrEqualTo(now()),
            404
        );

        $news->increment('views_count');

        $recent = $this->relatedPosts($news);
        $relatedCoins = $news->relatedCoins();
        $toc = $news->tableOfContents();

        $previous = NewsPost::query()->published()
            ->where('published_at', '<', $news->published_at)
            ->orderByDesc('published_at')
            ->first(['title', 'slug']);

        $next = NewsPost::query()->published()
            ->where('published_at', '>', $news->published_at)
            ->orderBy('published_at')
            ->first(['title', 'slug']);

        $seo = SeoService::forNewsArticle($news);

        return view('news.show', compact('news', 'recent', 'relatedCoins', 'toc', 'previous', 'next', 'seo'));
    }

    /**
     * Same-category posts first, then posts sharing a detected coin, padded
     * with the latest other published posts — mirrors
     * ArticleController::relatedArticles() so every post has a path back
     * from somewhere else on the site, never just an isolated leaf.
     */
    private function relatedPosts(NewsPost $news): Collection
    {
        $related = NewsPost::query()
            ->published()
            ->where('id', '!=', $news->id)
            ->where('category', $news->category)
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($related->count() < 3 && ! empty($news->coin_slugs)) {
            $excludeIds = $related->pluck('id')->push($news->id);

            $coinMatches = NewsPost::query()
                ->published()
                ->whereNotIn('id', $excludeIds)
                ->whereJsonContains('coin_slugs', $news->coin_slugs[0])
                ->latest('published_at')
                ->limit(3 - $related->count())
                ->get();

            $related = $related->concat($coinMatches);
        }

        if ($related->count() < 3) {
            $excludeIds = $related->pluck('id')->push($news->id);

            $padding = NewsPost::query()
                ->published()
                ->whereNotIn('id', $excludeIds)
                ->latest('published_at')
                ->limit(3 - $related->count())
                ->get();

            $related = $related->concat($padding);
        }

        return $related;
    }
}
