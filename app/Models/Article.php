<?php

namespace App\Models;

use App\Http\Controllers\SitemapController;
use App\Models\Concerns\HasTableOfContents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    use HasTableOfContents;

    protected $fillable = [
        'article_category_id', 'title', 'slug', 'excerpt', 'sections',
        'cover_image_url', 'meta_title', 'meta_description', 'related_coin_slugs',
        'key_takeaways', 'faq',
        'author_name', 'status', 'published_at',
    ];

    protected $casts = [
        'sections' => 'array',
        'related_coin_slugs' => 'array',
        'key_takeaways' => 'array',
        'faq' => 'array',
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

    public function getReadingTimeAttribute(): int
    {
        $words = str_word_count(strip_tags(implode(' ', (array) $this->sections)));

        return max(1, (int) ceil($words / 200));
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

    protected function tocSourceBlocks(): array
    {
        return (array) $this->sections;
    }
}
