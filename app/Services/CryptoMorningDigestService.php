<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use Illuminate\Support\Collection;

/**
 * Composes the data for the "Crypto Morning" digest email once per run —
 * shared by every subscriber's email (see SendMorningNewsletterJob), never
 * recomputed per-recipient.
 */
class CryptoMorningDigestService
{
    private const TOP_NEWS_LIMIT = 5;

    private const TOP_GAINERS_LIMIT = 5;

    public function __construct(private GlobalMarketService $globalMarket) {}

    public function compose(): array
    {
        return [
            'date' => now(),
            'fearGreed' => $this->globalMarket->getFearGreed(),
            'btc' => Cryptocurrency::where('slug', 'bitcoin')->first(),
            'eth' => Cryptocurrency::where('slug', 'ethereum')->first(),
            'topGainers' => $this->topGainers(),
            'topNews' => $this->topNews(),
        ];
    }

    private function topGainers(): Collection
    {
        return Cryptocurrency::query()
            ->active()
            ->whereNotNull('price_change_percentage_24h_in_currency')
            ->orderByDesc('price_change_percentage_24h_in_currency')
            ->limit(self::TOP_GAINERS_LIMIT)
            ->get();
    }

    /** Today's published posts first; padded with the latest older ones so a quiet news day never means an empty digest. */
    private function topNews(): Collection
    {
        $today = NewsPost::query()
            ->published()
            ->publishedToday()
            ->orderByDesc('published_at')
            ->limit(self::TOP_NEWS_LIMIT)
            ->get();

        if ($today->count() >= self::TOP_NEWS_LIMIT) {
            return $today;
        }

        $padding = NewsPost::query()
            ->published()
            ->whereNotIn('id', $today->pluck('id'))
            ->orderByDesc('published_at')
            ->limit(self::TOP_NEWS_LIMIT - $today->count())
            ->get();

        return $today->concat($padding);
    }
}
