<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Cryptocurrency;
use App\Services\SeoService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ArticleController extends Controller
{
    private const PER_PAGE = 9;

    public function index(): View
    {
        $categorySlug = (string) request()->query('category', '');
        $category = null;

        $query = Article::query()->published()->with('category')->latest('published_at');

        if ($categorySlug !== '') {
            $category = ArticleCategory::where('slug', $categorySlug)->first();
            $query->when($category, fn ($q) => $q->where('article_category_id', $category->id));
        }

        $articles = $query->paginate(self::PER_PAGE)->withQueryString();
        $categories = ArticleCategory::orderBy('name')->get();
        $seo = SeoService::forBlogIndex();

        return view('blog.index', compact('articles', 'categories', 'category', 'seo'));
    }

    public function show(Article $article): View
    {
        abort_unless(
            $article->status === 'published' && $article->published_at?->lessThanOrEqualTo(now()),
            404
        );

        $article->increment('views_count');

        $related = $this->relatedArticles($article);

        $relatedCoins = collect();
        if (! empty($article->related_coin_slugs)) {
            $relatedCoins = Cryptocurrency::query()
                ->whereIn('slug', $article->related_coin_slugs)
                ->get(['name', 'slug', 'symbol', 'image_url', 'current_price']);
        }

        $toc = $article->tableOfContents();

        $previous = Article::query()->published()
            ->where('published_at', '<', $article->published_at)
            ->orderByDesc('published_at')
            ->first(['title', 'slug']);

        $next = Article::query()->published()
            ->where('published_at', '>', $article->published_at)
            ->orderBy('published_at')
            ->first(['title', 'slug']);

        $seo = SeoService::forArticle($article);

        return view('blog.show', compact('article', 'related', 'relatedCoins', 'toc', 'previous', 'next', 'seo'));
    }

    /**
     * Same-category articles first, padded with the latest other published
     * articles when there aren't 3 in-category (covers both an
     * uncategorized article, and a category too small to fill 3 on its
     * own) — otherwise those articles have no automatic path back from any
     * other content page. Mirrored in InternalLinkAuditor.
     */
    private function relatedArticles(Article $article): Collection
    {
        $related = Article::query()
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->article_category_id, fn ($q) => $q->where('article_category_id', $article->article_category_id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($related->count() < 3) {
            $excludeIds = $related->pluck('id')->push($article->id);

            $padding = Article::query()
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
