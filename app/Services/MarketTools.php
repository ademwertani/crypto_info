<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * What AI agents can ask this site, through POST /mcp and through WebMCP in
 * the browser (resources/js/webmcp.js). Both read the same definitions,
 * resources/agents/tools.json. Read-only, public data.
 */
class MarketTools
{
    public function __construct(private HomeMarketService $market, private GlobalMarketService $global) {}

    /** @return list<object> Objects, so that an empty JSON object stays one. */
    public static function definitions(): array
    {
        return json_decode(file_get_contents(resource_path('agents/tools.json')), flags: JSON_THROW_ON_ERROR);
    }

    public static function exists(string $name): bool
    {
        return in_array($name, array_column(self::definitions(), 'name'), true);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException when the arguments make no sense; the message is for the agent.
     */
    public function call(string $name, array $arguments): array
    {
        return match ($name) {
            'search_coins' => $this->searchCoins($this->text($arguments, 'query')),
            'get_coin' => $this->getCoin($this->text($arguments, 'coin')),
            'list_coins' => $this->listCoins($arguments['sort'] ?? 'market_cap', $this->limit($arguments, 10, 50)),
            'get_market_overview' => $this->getMarketOverview(),
            'get_latest_news' => $this->getLatestNews($this->limit($arguments, 5, 10)),
            default => throw new InvalidArgumentException("Unknown tool: {$name}"),
        };
    }

    /** @return array<string, mixed> */
    private function searchCoins(string $query): array
    {
        $words = mb_strtolower($query);
        $found = $this->market->coins()
            ->filter(fn (Cryptocurrency $coin): bool => str_contains(mb_strtolower($coin->name), $words) || str_contains(mb_strtolower($coin->symbol), $words))
            // An exact symbol first; the rest stays sorted by market cap.
            ->sortBy(fn (Cryptocurrency $coin): int => mb_strtolower($coin->symbol) === $words ? 0 : 1)
            ->take(10);

        return $this->coinList($found);
    }

    /** @return array<string, mixed> */
    private function getCoin(string $name): array
    {
        $name = mb_strtolower($name);
        $coin = Cryptocurrency::query()->active()
            ->where(fn ($query) => $query->whereRaw('lower(slug) = ?', [$name])->orWhereRaw('lower(symbol) = ?', [$name])->orWhereRaw('lower(name) = ?', [$name]))
            ->orderByRaw('case when lower(slug) = ? then 0 else 1 end', [$name])
            ->orderBy('market_cap_rank')
            ->first();

        if (! $coin) {
            throw new InvalidArgumentException('No tracked cryptocurrency has that id, symbol or name. Use search_coins to find one.');
        }

        $number = fn (string $column): ?float => $coin->{$column} === null ? null : (float) $coin->{$column};

        return [
            ...$this->summary($coin),
            'change_1h_percent' => $number('price_change_percentage_1h_in_currency'),
            'change_7d_percent' => $number('price_change_percentage_7d_in_currency'),
            'high_24h_usd' => $number('high_24h'),
            'low_24h_usd' => $number('low_24h'),
            'circulating_supply' => $number('circulating_supply'),
            'max_supply' => $number('max_supply'),
            'all_time_high_usd' => $number('ath'),
            'all_time_high_date' => $coin->ath_date?->toDateString(),
            'change_from_all_time_high_percent' => $number('ath_change_percentage'),
            'as_of' => $coin->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function listCoins(mixed $sort, int $limit): array
    {
        $coins = $this->market->coins();
        $known = $coins->whereNotNull('price_change_percentage_24h_in_currency');

        return $this->coinList((match ($sort) {
            'market_cap' => $coins,
            'gainers' => $known->sortByDesc($this->market->change(...)),
            'losers' => $known->sortBy($this->market->change(...)),
            'volume' => $coins->sortByDesc(fn (Cryptocurrency $coin): float => (float) $coin->total_volume),
            default => throw new InvalidArgumentException('"sort" must be market_cap, gainers, losers or volume.'),
        })->take($limit));
    }

    /** @return array<string, mixed> */
    private function getMarketOverview(): array
    {
        $stats = $this->global->getGlobalStats();
        $known = fn (string $key): int|float|null => ($stats[$key] ?? 0) ?: null;
        $breadth = $this->market->breadth();

        return [
            'global_market_cap_usd' => $known('total_market_cap'),
            'global_market_cap_change_24h_percent' => $known('total_market_cap') ? $stats['market_cap_change_24h'] : null,
            'global_volume_24h_usd' => $known('total_volume_24h'),
            'bitcoin_dominance_percent' => $known('btc_dominance'),
            'ethereum_dominance_percent' => $known('eth_dominance'),
            'fear_and_greed_index' => $stats['fng_value'] ?? null,
            'fear_and_greed_label' => $stats['fng_classification'] ?? null,
            'tracked_coins' => $this->market->coins()->count(),
            'tracked_coins_up_24h' => $breadth['up'],
            'tracked_coins_down_24h' => $breadth['down'],
            'as_of' => $this->market->updatedAt()?->toIso8601String(),
            'url' => route('crypto.index'),
        ];
    }

    /** @return array<string, mixed> */
    private function getLatestNews(int $limit): array
    {
        return ['articles' => NewsPost::query()->published()->latest('published_at')->limit($limit)
            ->get(['title', 'slug', 'excerpt', 'category', 'published_at'])
            ->map(fn (NewsPost $post): array => [
                'title' => $post->title,
                'summary' => $post->excerpt,
                'category' => $post->category,
                'published_at' => $post->published_at?->toIso8601String(),
                'url' => route('news.show', $post->slug),
            ])->all()];
    }

    /**
     * @param  Collection<int, Cryptocurrency>  $coins
     * @return array<string, mixed>
     */
    private function coinList(Collection $coins): array
    {
        return [
            'as_of' => $this->market->updatedAt()?->toIso8601String(),
            'coins' => $coins->map($this->summary(...))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function summary(Cryptocurrency $coin): array
    {
        return [
            'id' => $coin->slug,
            'name' => $coin->name,
            'symbol' => mb_strtoupper($coin->symbol),
            'rank' => $coin->market_cap_rank,
            'price_usd' => (float) $coin->current_price,
            'change_24h_percent' => $coin->price_change_percentage_24h_in_currency === null ? null : $this->market->change($coin),
            'market_cap_usd' => (float) $coin->market_cap,
            'volume_24h_usd' => (float) $coin->total_volume,
            'url' => route('crypto.show', $coin->slug),
        ];
    }

    /** @param array<string, mixed> $arguments */
    private function text(array $arguments, string $key): string
    {
        $value = $arguments[$key] ?? null;

        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 100) {
            throw new InvalidArgumentException("\"{$key}\" must be a text of 1 to 100 characters.");
        }

        return trim($value);
    }

    /** @param array<string, mixed> $arguments */
    private function limit(array $arguments, int $default, int $most): int
    {
        $limit = $arguments['limit'] ?? $default;

        if (! is_int($limit) || $limit < 1 || $limit > $most) {
            throw new InvalidArgumentException("\"limit\" must be a whole number from 1 to {$most}.");
        }

        return $limit;
    }
}
