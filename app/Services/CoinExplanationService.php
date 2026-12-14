<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use App\Models\News;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "AI Analysis" on coin pages: why the price moved today. The page itself
 * never waits for an AI — it shows a stored explanation, or lets the
 * visitor's browser ask for one afterwards (Api\CoinController::explanation).
 */
class CoinExplanationService
{
    // After a failure or a text that didn't pass the checks, leave the coin
    // alone for a while instead of paying for the same result again.
    private const RETRY_AFTER_MINUTES = 15;

    private const HEADLINE_HOURS = 48;

    public function __construct(
        private AiSummaryService $ai,
        private AiContentChecker $checker,
        private GlobalMarketService $market,
    ) {}

    /**
     * The explanation already written for this coin, if it still fits what
     * the page shows.
     *
     * @return array{text: string, generated_at: Carbon}|null
     */
    public function current(Cryptocurrency $coin): ?array
    {
        $stored = Cache::get($this->key($coin));

        // "Solana is down 3%" must not stay above a price that is up again.
        if (! is_array($stored) || ($stored['change'] >= 0) !== ($this->change($coin) >= 0)) {
            return null;
        }

        return ['text' => $stored['text'], 'generated_at' => Carbon::parse($stored['generated_at'])];
    }

    /** Whether asking for a new explanation makes sense right now. */
    public function canGenerate(Cryptocurrency $coin): bool
    {
        return config('ai.explanations.enabled')
            && $coin->is_active !== false
            && abs($this->change($coin)) >= config('ai.explanations.min_change')
            && ! Cache::has($this->key($coin).':failed')
            && ! $this->limitReached()
            && $this->ai->canExplainPrices();
    }

    /**
     * Calls the AI, which takes a few seconds. Returns null when there is
     * nothing to explain, the limits are reached, or no text passed the
     * checks.
     *
     * @return array{text: string, generated_at: Carbon}|null
     */
    public function generate(Cryptocurrency $coin): ?array
    {
        if ($existing = $this->current($coin)) {
            return $existing;
        }

        if (! $this->canGenerate($coin)) {
            return null;
        }

        // Two visitors on the same coin at the same moment: one call.
        return Cache::lock($this->key($coin).':lock', 90)->get(function () use ($coin): ?array {
            $text = $this->write($coin);

            if ($text === null) {
                Cache::put($this->key($coin).':failed', true, now()->addMinutes(self::RETRY_AFTER_MINUTES));

                return null;
            }

            Cache::put($this->key($coin), [
                'text' => $text,
                'change' => $this->change($coin),
                'generated_at' => now()->toIso8601String(),
            ], now()->addMinutes((int) config('ai.explanations.cache_minutes')));

            return $this->current($coin);
        }) ?: null;
    }

    private function write(Cryptocurrency $coin): ?string
    {
        $facts = $this->facts($coin);
        $context = $facts;

        // Second attempt with the checker's remarks: it settles most cases.
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            if ($this->limitReached()) {
                return null;
            }

            RateLimiter::hit('ai-explanations:minute', 60);
            RateLimiter::hit('ai-explanations:day', 86400);

            $text = $this->ai->whyPriceMoved($coin->name, $this->change($coin), $context);

            if ($text === null) {
                return null;
            }

            $text = trim((string) preg_replace('/\s+/u', ' ', AiHtmlSanitizer::toText($text)));
            $issues = $this->checker->explanationIssues($facts, $text);

            if ($issues === []) {
                return $text;
            }

            $context = $facts."\n\nYour previous answer was: ".$text."\nIt was refused. Write it again without these problems:\n- ".implode("\n- ", $issues);
        }

        return null;
    }

    private function limitReached(): bool
    {
        return RateLimiter::tooManyAttempts('ai-explanations:minute', (int) config('ai.explanations.max_per_minute'))
            || RateLimiter::tooManyAttempts('ai-explanations:day', (int) config('ai.explanations.max_per_day'));
    }

    /** Everything the AI may use, one statement per line (the checker reads it line by line too). */
    private function facts(Cryptocurrency $coin): string
    {
        $name = $coin->name.' ('.strtoupper((string) $coin->symbol).')';
        $facts = [
            "{$name} is ".$this->movement($this->change($coin)).' over the last 24 hours, at '.$coin->formattedPrice().'.',
        ];

        if ($coin->price_change_percentage_1h_in_currency !== null) {
            $facts[] = "{$name} is ".$this->movement((float) $coin->price_change_percentage_1h_in_currency).' over the last hour.';
        }

        if ($coin->price_change_percentage_7d_in_currency !== null) {
            $facts[] = "{$name} is ".$this->movement((float) $coin->price_change_percentage_7d_in_currency).' over the last 7 days.';
        }

        $turnover = (float) $coin->market_cap > 0 ? round((float) $coin->total_volume / (float) $coin->market_cap * 100, 1) : 0.0;

        if ($turnover > 0) {
            $facts[] = "Its trading volume over the last 24 hours equals {$turnover}% of its market value.";
        }

        $stats = $this->market->getGlobalStats();

        if (($stats['total_market_cap'] ?? 0) > 0) {
            $facts[] = 'The value of the whole crypto market is '.$this->movement((float) $stats['market_cap_change_24h']).' over the last 24 hours.';
        }

        if ($coin->slug !== 'bitcoin' && $bitcoin = Cryptocurrency::query()->active()->firstWhere('slug', 'bitcoin')) {
            $facts[] = 'Bitcoin (BTC) is '.$this->movement($this->change($bitcoin)).' over the last 24 hours.';
        }

        if (($stats['fng_value'] ?? null) !== null && ($stats['fng_timestamp'] ?? null) !== null) {
            $facts[] = "The Fear & Greed Index, which measures market sentiment, is at {$stats['fng_value']} out of 100 ({$stats['fng_classification']}).";
        }

        $headlines = $this->headlines($coin);

        $facts[] = $headlines->isEmpty()
            ? "None of the headlines we follow named {$coin->name} in the last ".self::HEADLINE_HOURS.' hours.'
            : 'Headlines that named '.$coin->name.' in the last '.self::HEADLINE_HOURS.' hours:';

        return implode("\n", [
            ...$facts,
            ...$headlines->map(fn (News $item): string => "- {$item->source}: {$item->title}"),
        ]);
    }

    /** @return Collection<int, News> */
    private function headlines(Cryptocurrency $coin): Collection
    {
        // Case matters: the symbol NEAR is a coin, "near" is not.
        $names = array_map(
            fn (string $name): string => preg_quote($name, '/'),
            array_filter([$coin->name, strtoupper((string) $coin->symbol)], fn (string $name): bool => mb_strlen($name) >= 3)
        );

        if ($names === []) {
            return collect();
        }

        return News::query()
            ->where('status', '!=', News::STATUS_HIDDEN)
            ->whereBetween('published_at', [now()->subHours(self::HEADLINE_HOURS), now()])
            ->latest('published_at')
            ->limit(200)
            ->get(['title', 'source'])
            ->filter(fn (News $item): bool => (bool) preg_match('/(?<![\p{L}\p{N}])(?:'.implode('|', $names).')(?![\p{L}\p{N}])/u', $item->title))
            ->take(5)
            ->values();
    }

    private function movement(float $change): string
    {
        return round(abs($change), 1) == 0.0
            ? 'unchanged'
            : ($change > 0 ? 'up ' : 'down ').round(abs($change), 1).'%';
    }

    private function change(Cryptocurrency $coin): float
    {
        return (float) $coin->price_change_percentage_24h_in_currency;
    }

    private function key(Cryptocurrency $coin): string
    {
        return 'coin_explanation:'.$coin->slug;
    }
}
