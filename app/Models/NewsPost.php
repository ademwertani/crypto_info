<?php

namespace App\Models;

use App\Http\Controllers\SitemapController;
use App\Models\Concerns\HasQualityReview;
use App\Models\Concerns\HasTableOfContents;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class NewsPost extends Model
{
    use HasQualityReview, HasTableOfContents, HasUniqueSlug;

    /**
     * Fixed small taxonomy — deliberately short so the /news/archive filter
     * stays scannable. Keys are stored in `category`; labels are looked up
     * via __('news.category.'.$key) so they stay translatable.
     */
    public const CATEGORIES = [
        'market', 'bitcoin', 'ethereum', 'altcoins', 'defi', 'nft', 'regulation', 'technology',
    ];

    // A post counts as "breaking" for its first few hours on site — used by
    // the card badge and the homepage "Breaking News" section only, never
    // stored (it's a function of now(), not a fact about the post).
    private const BREAKING_WINDOW_HOURS = 3;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'category',
        'coin_slugs', 'key_takeaways', 'faq',
        'status', 'quality_status', 'quality_issues',
        'published_at', 'meta_title', 'meta_description',
        'source_url', 'source_url_hash', 'source_name', 'author_name',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'coin_slugs' => 'array',
        'key_takeaways' => 'array',
        'faq' => 'array',
        'quality_issues' => 'array',
        'views_count' => 'integer',
    ];

    protected $attributes = [
        'author_name' => 'CryptoInfo Editorial Team',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $post) {
            if ($post->isDirty('source_url')) {
                $post->source_url_hash = filled($post->source_url) ? News::hashUrl($post->source_url) : null;
            }
        });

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

    /** Published today (site timezone), newest first — powers /news/today. */
    public function scopePublishedToday(Builder $query): Builder
    {
        return $query->whereDate('published_at', now()->toDateString());
    }

    /** Everything except today's posts — powers /news/archive. */
    public function scopePublishedBeforeToday(Builder $query): Builder
    {
        return $query->whereDate('published_at', '<', now()->toDateString());
    }

    public function isBreaking(): bool
    {
        return (bool) $this->published_at?->greaterThanOrEqualTo(now()->subHours(self::BREAKING_WINDOW_HOURS));
    }

    public function categoryLabel(): string
    {
        $key = $this->category ?: 'market';

        return __('news.category.'.$key) !== 'news.category.'.$key
            ? __('news.category.'.$key)
            : ucfirst($key);
    }

    /** Single batched query — never call in a loop over multiple posts. */
    public function relatedCoins(): Collection
    {
        if (empty($this->coin_slugs)) {
            return collect();
        }

        return Cryptocurrency::query()
            ->whereIn('slug', $this->coin_slugs)
            ->get(['name', 'slug', 'symbol', 'image_url', 'current_price']);
    }

    protected function tocSourceBlocks(): array
    {
        return [(string) $this->content];
    }
}
