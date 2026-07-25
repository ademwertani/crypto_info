<?php

namespace App\Models;

use App\Services\AffiliateExchangeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Platform extends Model
{
    protected $fillable = [
        'slug', 'name', 'type',
        'hq_country', 'requires_kyc', 'supports_cards', 'best_for',
        'pros', 'cons',
        'fee_summary', 'data_verified_at',
        'affiliate_url', 'status',
        'coin_cta_priority', 'max_coin_rank', 'excluded_coin_slugs',
    ];

    protected $casts = [
        'pros' => 'array',
        'cons' => 'array',
        'requires_kyc' => 'boolean',
        'supports_cards' => 'boolean',
        'data_verified_at' => 'datetime',
        'coin_cta_priority' => 'integer',
        'max_coin_rank' => 'integer',
        'excluded_coin_slugs' => 'array',
    ];

    protected static function booted(): void
    {
        // An admin reordering/toggling exchanges for the coin-page CTA
        // should take effect immediately, not after the cache TTL expires.
        static::saved(fn () => Cache::forget(AffiliateExchangeService::CACHE_KEY));
        static::deleted(fn () => Cache::forget(AffiliateExchangeService::CACHE_KEY));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /** Exchanges eligible for the coin-detail-page CTA, in display order. */
    public function scopeFeaturedForCoinCta(Builder $query): Builder
    {
        return $query->where('type', 'exchange')
            ->where('status', 'published')
            ->whereNotNull('coin_cta_priority')
            ->orderBy('coin_cta_priority');
    }

    /**
     * Best-effort "does this platform plausibly list this coin" check —
     * see the migration comment on max_coin_rank for why this is a
     * heuristic (rank ceiling + explicit denylist) rather than a live
     * per-exchange listing lookup.
     */
    public function isAvailableForCoin(Cryptocurrency $coin): bool
    {
        if (in_array($coin->slug, $this->excluded_coin_slugs ?? [], true)) {
            return false;
        }

        if ($this->max_coin_rank !== null && $coin->market_cap_rank !== null && $coin->market_cap_rank > $this->max_coin_rank) {
            return false;
        }

        return true;
    }

    public function comparisonsAsA(): HasMany
    {
        return $this->hasMany(PlatformComparison::class, 'platform_a_id');
    }

    public function comparisonsAsB(): HasMany
    {
        return $this->hasMany(PlatformComparison::class, 'platform_b_id');
    }

    /** True once a human has confirmed fee_summary against the platform's real pricing page. */
    public function isFeeVerified(): bool
    {
        return $this->data_verified_at !== null;
    }
}
