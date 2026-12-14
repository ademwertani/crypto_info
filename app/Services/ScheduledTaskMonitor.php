<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Lightweight "did it run, when, did it succeed" tracking for the artisan
 * commands that have no other admin-UI visibility — unlike
 * newsletter:send-morning, which is tracked via a real Bus::batch() (see
 * App\Models\JobBatch), these just run silently to storage/logs/*.log.
 * Cache-backed, no new table: App\Listeners\RecordScheduledTaskStatus
 * writes a status here every time a tracked command exits (scheduled or
 * run by hand); this class only reads it back for the dashboard widget.
 */
class ScheduledTaskMonitor
{
    /** Command signature => human label, shown on the dashboard widget. */
    public const TRACKED_COMMANDS = [
        'app:fetch-crypto-data' => 'Fetch crypto market data',
        'app:fetch-news' => 'Import RSS news',
        'news:generate' => 'Write AI news posts',
        'blog:generate' => 'Generate AI blog articles',
        'pages:generate' => 'Generate money pages',
        'seo:audit' => 'SEO audit',
        'seo:internal-links' => 'Internal link audit',
        'images:warm-coin-cache' => 'Warm coin image cache',
    ];

    /**
     * Minutes after which a scheduled task counts as late: its interval in
     * routes/console.php plus a margin. The others are only run by hand.
     */
    private const LATE_AFTER_MINUTES = [
        'app:fetch-crypto-data' => 30,
        'app:fetch-news' => 70,
        'news:generate' => 240,
        'blog:generate' => 1500,
        'images:warm-coin-cache' => 1500,
    ];

    private const CACHE_PREFIX = 'scheduled_task_status:';

    private const MESSAGE_PREFIX = 'scheduled_task_message:';

    /**
     * One line on what the run did, written by the command itself. An exit
     * code alone hid a four-month outage: news:generate ended "successfully"
     * every three hours without writing a single post.
     */
    public static function describe(string $command, string $message): void
    {
        Cache::forever(self::MESSAGE_PREFIX.$command, mb_strimwidth(IntegrationMonitor::redact($message), 0, 300, '…'));
    }

    public static function record(string $command, int $exitCode): void
    {
        Cache::forever(self::CACHE_PREFIX.$command, [
            'success' => $exitCode === 0,
            'exit_code' => $exitCode,
            'finished_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, array{label: string, success: ?bool, exit_code: ?int, finished_at: ?Carbon, late: bool, message: ?string}>
     */
    public static function statuses(): array
    {
        $result = [];

        foreach (self::TRACKED_COMMANDS as $command => $label) {
            $status = Cache::get(self::CACHE_PREFIX.$command);
            $finishedAt = isset($status['finished_at']) ? Carbon::parse($status['finished_at']) : null;

            $result[$command] = [
                'label' => $label,
                'success' => $status['success'] ?? null,
                'exit_code' => $status['exit_code'] ?? null,
                'finished_at' => $finishedAt,
                // Most likely the cron job that runs the scheduler stopped.
                'late' => $finishedAt !== null
                    && isset(self::LATE_AFTER_MINUTES[$command])
                    && $finishedAt->lt(now()->subMinutes(self::LATE_AFTER_MINUTES[$command])),
                'message' => Cache::get(self::MESSAGE_PREFIX.$command),
            ];
        }

        return $result;
    }
}
