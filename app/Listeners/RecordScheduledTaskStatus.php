<?php

namespace App\Listeners;

use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Events\CommandFinished;

/**
 * Fires for every artisan command run in the process (Symfony Console's
 * terminate event, see Illuminate\Foundation\Console\Kernel) — scheduled,
 * manual, or from a test. Only records the ones ScheduledTaskMonitor
 * actually tracks; everything else (migrate, tinker, test runs, ...) is
 * ignored.
 */
class RecordScheduledTaskStatus
{
    public function handle(CommandFinished $event): void
    {
        if (! array_key_exists($event->command, ScheduledTaskMonitor::TRACKED_COMMANDS)) {
            return;
        }

        ScheduledTaskMonitor::record($event->command, $event->exitCode);
    }
}
