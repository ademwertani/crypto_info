<?php

namespace App\Models;

use App\Services\CoinImageCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Cryptocurrency extends Model
{
    protected $fillable = [
        'name',
        'symbol',
        'slug',
        'image_url',
        'current_price',
        'market_cap',
        'market_cap_rank',
        'is_active',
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
    ];

    protected $casts = [
        'current_price' => 'decimal:10',
        'market_cap' => 'decimal:2',
        'fully_diluted_valuation' => 'decimal:2',
        'total_volume' => 'decimal:2',
        'high_24h' => 'decimal:10',
        'low_24h' => 'decimal:10',
        'price_change_percentage_1h_in_currency' => 'decimal:4',
        'price_change_percentage_24h_in_currency' => 'decimal:4',
        'price_change_percentage_7d_in_currency' => 'decimal:4',
        'circulating_supply' => 'decimal:2',
        'total_supply' => 'decimal:2',
        'max_supply' => 'decimal:2',
        'ath' => 'decimal:10',
        'ath_change_percentage' => 'decimal:4',
        'ath_date' => 'datetime',
        'atl' => 'decimal:10',
        'atl_change_percentage' => 'decimal:4',
        'atl_date' => 'datetime',
        'sparkline_7d' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Coins in the latest sync. Use it wherever coins are listed, ranked or
     * counted — the others keep their page, but their price is frozen at
     * the day they left the top 250.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Format price for display — avoids scientific notation on tiny values. */
    public function formattedPrice(): string
    {
        $price = (float) $this->current_price;

        $decimals = match (true) {
            $price === 0.0 => 2,
            $price < 0.00001 => 10,
            $price < 0.01 => 6,
            $price < 1 => 4,
            default => 2,
        };

        return '$'.number_format($price, $decimals);
    }

    /** Returns a Tailwind CSS text-color class based on sign of a percentage. */
    public static function percentColor(?float $value): string
    {
        if ($value === null) {
            return 'text-gray-400';
        }

        return $value >= 0 ? 'text-emerald-400' : 'text-red-400';
    }

    /** Returns ▲ or ▼ arrow for a percentage value. */
    public static function percentArrow(?float $value): string
    {
        if ($value === null) {
            return '';
        }

        return $value >= 0 ? '▲' : '▼';
    }

    /**
     * Self-hosted WebP thumbnail if it's already been warmed (see
     * CoinImageCacheService), otherwise the original remote CoinGecko URL —
     * never broken, never a blocking fetch during a page render.
     */
    public function displayImageUrl(): ?string
    {
        if (blank($this->image_url)) {
            return null;
        }

        return app(CoinImageCacheService::class)->localUrlFor($this) ?? $this->image_url;
    }
}
