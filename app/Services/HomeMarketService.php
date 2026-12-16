<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Figures of the homepage about the coins this site tracks, i.e. the ones in
 * the latest sync (about 250). Reads the database only: no API is called and
 * nothing is estimated. For the whole market, see GlobalMarketService.
 */
class HomeMarketService
{
    // Short, so the lists never trail the price table by more than a minute.
    private const CACHE_SECONDS = 60;

    private const LIST_LENGTH = 5;

    /** @var Collection<int, Cryptocurrency>|null */
    private ?Collection $coins = null;

    /**
     * Number of tracked coins, for the parts shared by every page. Same cache
     * as the homepage; 0 while the database is not there yet.
     */
    public static function trackedCount(): int
    {
        return rescue(fn (): int => Cache::remember('crypto_total_count', 300, fn (): int => Cryptocurrency::active()->count()), 0, report: false);
    }

    /**
     * Every tracked coin, largest first.
     *
     * @return Collection<int, Cryptocurrency>
     */
    public function coins(): Collection
    {
        return $this->coins ??= collect(Cache::remember('home_market_coins', self::CACHE_SECONDS, fn (): array => DB::table('cryptocurrencies')
            ->select([
                'id', 'name', 'symbol', 'slug', 'image_url', 'current_price', 'market_cap', 'market_cap_rank', 'total_volume',
                'price_change_percentage_24h_in_currency', 'ath', 'ath_change_percentage', 'updated_at',
            ])
            ->where('is_active', true)
            ->orderBy('market_cap_rank')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all()
        ))->map(fn (array $row): Cryptocurrency => (new Cryptocurrency)->forceFill($row));
    }

    public function updatedAt(): ?Carbon
    {
        $latest = $this->coins()->max('updated_at');

        return $latest ? Carbon::parse($latest) : null;
    }

    /**
     * How many coins rose, fell or stayed put (0.00%) over 24 hours.
     *
     * @return array{up: int, down: int, flat: int}
     */
    public function breadth(): array
    {
        $changes = $this->changes();

        return [
            'up' => $changes->filter(fn (float $change): bool => $change >= 0.005)->count(),
            'down' => $changes->filter(fn (float $change): bool => $change <= -0.005)->count(),
            'flat' => $changes->filter(fn (float $change): bool => abs($change) < 0.005)->count(),
        ];
    }

    /** @return Collection<int, Cryptocurrency> Same order as /gainers. */
    public function gainers(): Collection
    {
        return $this->withChange()->sortByDesc($this->change(...))->filter(fn ($coin): bool => $this->change($coin) > 0)->take(self::LIST_LENGTH)->values();
    }

    /** @return Collection<int, Cryptocurrency> Same order as /losers. */
    public function losers(): Collection
    {
        return $this->withChange()->sortBy($this->change(...))->filter(fn ($coin): bool => $this->change($coin) < 0)->take(self::LIST_LENGTH)->values();
    }

    /** @return Collection<int, Cryptocurrency> By 24h volume, like /trending. */
    public function mostTraded(): Collection
    {
        return $this->coins()->sortByDesc(fn ($coin): float => (float) $coin->total_volume)->filter(fn ($coin): bool => (float) $coin->total_volume > 0)->take(self::LIST_LENGTH)->values();
    }

    /** How many coins did better than Bitcoin over 24 hours. */
    public function aheadOfBitcoin(): ?int
    {
        $bitcoin = $this->withChange()->firstWhere('slug', 'bitcoin');

        return $bitcoin ? $this->changes()->filter(fn (float $change): bool => $change > $this->change($bitcoin))->count() : null;
    }

    /** Share of the ten largest coins in the value of all tracked coins, in percent. */
    public function topTenShare(): ?float
    {
        $caps = $this->coins()->map(fn ($coin): float => (float) $coin->market_cap);

        return $caps->count() > 10 && $caps->sum() > 0 ? $caps->sortDesc()->take(10)->sum() / $caps->sum() * 100 : null;
    }

    public function change(Cryptocurrency $coin): float
    {
        return (float) $coin->price_change_percentage_24h_in_currency;
    }

    /** @return Collection<int, Cryptocurrency> */
    private function withChange(): Collection
    {
        return $this->coins()->filter(fn ($coin): bool => $coin->price_change_percentage_24h_in_currency !== null);
    }

    /** @return Collection<int, float> */
    private function changes(): Collection
    {
        return $this->withChange()->map($this->change(...));
    }
}
