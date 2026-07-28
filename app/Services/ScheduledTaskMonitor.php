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
        'app:fetch-news' => 'Fetch RSS news (legacy feed)',
        'news:generate' => 'Generate AI news posts',
        'blog:generate' => 'Generate AI blog articles',
        'pages:generate' => 'Generate money pages',
        'seo:audit' => 'SEO audit',
        'seo:internal-links' => 'Internal link audit',
        'images:warm-coin-cache' => 'Warm coin image cache',
    ];

    private const CACHE_PREFIX = 'scheduled_task_status:';

    public static function record(string $command, int $exitCode): void
    {
        Cache::forever(self::CACHE_PREFIX.$command, [
            'success' => $exitCode === 0,
            'exit_code' => $exitCode,
            'finished_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, array{label: string, success: ?bool, exit_code: ?int, finished_at: ?Carbon}>
     */
    public static function statuses(): array
    {
        $result = [];

        foreach (self::TRACKED_COMMANDS as $command => $label) {
            $status = Cache::get(self::CACHE_PREFIX.$command);

            $result[$command] = [
                'label' => $label,
                'success' => $status['success'] ?? null,
                'exit_code' => $status['exit_code'] ?? null,
                'finished_at' => isset($status['finished_at']) ? Carbon::parse($status['finished_at']) : null,
            ];
        }

        return $result;
    }
}
