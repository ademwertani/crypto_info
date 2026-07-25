<?php

namespace App\Models;

use App\Http\Controllers\SitemapController;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content',
        'status', 'published_at', 'meta_title', 'meta_description',
        'source_url', 'source_name',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $post) {
            // Same guard as MoneyPage/Article::booted() — only sitemap-
            // relevant changes bust the cache, not every save.
            if ($post->wasRecentlyCreated || $post->wasChanged(['status', 'published_at', 'slug'])) {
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
        $words = str_word_count(strip_tags((string) $this->content));

        return max(1, (int) ceil($words / 200));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }
}
