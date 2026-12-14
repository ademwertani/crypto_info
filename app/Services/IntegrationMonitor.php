<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Last known state of every external API, for the admin dashboard and
 * `app:check-apis`. The AI news stopped for four months without anyone
 * noticing because the only trace was a log file; this is the place that
 * failure now shows up. Cache-backed like ScheduledTaskMonitor, no table.
 */
class IntegrationMonitor
{
    private const CACHE_PREFIX = 'integration_status:';

    /** @return array<string, string> key => label */
    public static function integrations(): array
    {
        $feeds = collect(config('news.feeds'))
            ->mapWithKeys(fn (string $url, string $name): array => [Str::slug($name) => "{$name} — RSS feed"])
            ->all();

        return [
            'coingecko' => 'CoinGecko — prices and market data',
            'alternative-me' => 'Alternative.me — Fear & Greed Index',
            ...$feeds,
            'groq' => 'Groq — AI news and articles',
            'openai' => 'OpenAI — AI explanations and summaries',
        ];
    }

    public static function success(string $integration): void
    {
        Cache::forever(self::CACHE_PREFIX.$integration, [
            'ok' => true,
            'message' => null,
            'checked_at' => now()->toIso8601String(),
            'last_success_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Records the failure and logs it — but only when the message changes
     * or an hour has passed, so an API that is down all night leaves a few
     * lines in laravel.log instead of thousands.
     */
    public static function failure(string $integration, string $message): void
    {
        $message = self::redact($message);
        $previous = Cache::get(self::CACHE_PREFIX.$integration, []);

        Cache::forever(self::CACHE_PREFIX.$integration, [
            'ok' => false,
            'message' => $message,
            'checked_at' => now()->toIso8601String(),
            'last_success_at' => $previous['last_success_at'] ?? null,
        ]);

        if (Cache::add('integration_logged:'.$integration.':'.sha1($message), true, now()->addHour())) {
            Log::error((self::integrations()[$integration] ?? $integration).': '.$message);
        }
    }

    /**
     * @return array<string, array{label: string, ok: ?bool, message: ?string, checked_at: ?Carbon, last_success_at: ?Carbon}>
     */
    public static function statuses(): array
    {
        $result = [];

        foreach (self::integrations() as $integration => $label) {
            $status = Cache::get(self::CACHE_PREFIX.$integration, []);

            $result[$integration] = [
                'label' => $label,
                'ok' => $status['ok'] ?? null,
                'message' => $status['message'] ?? null,
                'checked_at' => isset($status['checked_at']) ? Carbon::parse($status['checked_at']) : null,
                'last_success_at' => isset($status['last_success_at']) ? Carbon::parse($status['last_success_at']) : null,
            ];
        }

        return $result;
    }

    /**
     * API error messages quote back part of the key ("Incorrect API key
     * provided: sk-proj-ab***yz") and the account's organization id. Neither
     * belongs in a log file or on an admin screen.
     */
    public static function redact(string $message): string
    {
        $message = (string) preg_replace('/\b(sk|gsk|org|proj)[-_][A-Za-z0-9*_\-]{6,}/', '$1-[hidden]', $message);
        $message = (string) preg_replace('/(Bearer\s+)\S+/i', '$1[hidden]', $message);

        return mb_strimwidth(trim($message), 0, 300, '…');
    }
}
