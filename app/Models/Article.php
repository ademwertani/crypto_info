<?php

namespace App\Models;

use App\Http\Controllers\SitemapController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    protected $fillable = [
        'article_category_id', 'title', 'slug', 'excerpt', 'sections',
        'cover_image_url', 'meta_title', 'meta_description', 'related_coin_slugs',
        'author_name', 'status', 'published_at',
    ];

    protected $casts = [
        'sections' => 'array',
        'related_coin_slugs' => 'array',
        'published_at' => 'datetime',
        'views_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $article) {
            // Guarded to status/published_at/slug — not every save: this
            // model's views_count is incremented on every page view
            // (ArticleController::show()), which also fires this event.
            // Busting the sitemap cache on every visit would defeat the
            // point of caching it. Same pattern as MoneyPage::booted().
            if ($article->wasRecentlyCreated || $article->wasChanged(['status', 'published_at', 'slug'])) {
                SitemapController::invalidateCache();
            }
        });

        static::deleted(fn () => SitemapController::invalidateCache());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }
}
