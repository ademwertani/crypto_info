<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One item imported from a publisher's RSS feed — the raw material, not the
 * article. `news:generate` writes a NewsPost from it when that makes sense;
 * until then (or if it never does) /news still shows it as a headline
 * linking to the publisher.
 */
class News extends Model
{
    /** Waiting for news:generate. Stays pending between failed attempts. */
    public const STATUS_PENDING = 'pending';

    /** An article exists (news_post_id) — published, or a draft to review. */
    public const STATUS_PROCESSED = 'processed';

    /** Deliberately not rewritten, see status_reason. Still a headline. */
    public const STATUS_SKIPPED = 'skipped';

    /** Every attempt failed, see status_reason. Still a headline. */
    public const STATUS_FAILED = 'failed';

    /** Taken off the site by an admin. Never shown, never rewritten. */
    public const STATUS_HIDDEN = 'hidden';

    public const STATUSES = [
        self::STATUS_PENDING => 'Waiting',
        self::STATUS_PROCESSED => 'Article written',
        self::STATUS_SKIPPED => 'Not rewritten',
        self::STATUS_FAILED => 'Failed',
        self::STATUS_HIDDEN => 'Hidden',
    ];

    // Past this, a headline is no longer "latest": better an empty section
    // than last month's news if the feeds ever stop.
    private const HEADLINE_MAX_AGE_DAYS = 7;

    protected $table = 'news';

    protected $fillable = [
        'title', 'slug', 'summary', 'ai_summary', 'url', 'url_hash',
        'source', 'image_url', 'coin_slugs', 'sentiment', 'published_at',
        'views_count', 'status', 'status_reason', 'attempts', 'processed_at',
        'news_post_id',
    ];

    protected $casts = [
        'coin_slugs' => 'array',
        'published_at' => 'datetime',
        'processed_at' => 'datetime',
        'views_count' => 'integer',
        'attempts' => 'integer',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'attempts' => 0,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $item) {
            if ($item->isDirty('url') && ! $item->isDirty('url_hash')) {
                $item->url_hash = self::hashUrl((string) $item->url);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(NewsPost::class, 'news_post_id');
    }

    /**
     * What /news lists next to our own articles: recent items that don't
     * already have a published article (which has its own card).
     */
    public function scopeHeadlines(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', self::STATUS_HIDDEN)
            ->whereBetween('published_at', [now()->subDays(self::HEADLINE_MAX_AGE_DAYS), now()])
            ->whereDoesntHave('post', fn (Builder $post) => $post->published())
            ->latest('published_at');
    }

    /**
     * The link without tracking parameters, so the same article always has
     * the same address whichever campaign tags the feed adds.
     */
    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);

        if ($parts === false || empty($parts['host'])) {
            return $url;
        }

        parse_str($parts['query'] ?? '', $query);
        $query = array_filter(
            $query,
            fn (string|int $key) => ! preg_match('/^(utm_.+|fbclid|gclid|mc_cid|mc_eid)$/i', (string) $key),
            ARRAY_FILTER_USE_KEY
        );

        return 'https://'.strtolower($parts['host']).rtrim($parts['path'] ?? '', '/').($query ? '?'.http_build_query($query) : '');
    }

    /** Keep in step with the copies in the 2026_12_13 migrations, which filled the existing rows. */
    public static function hashUrl(string $url): string
    {
        return sha1(self::normalizeUrl($url));
    }
}
