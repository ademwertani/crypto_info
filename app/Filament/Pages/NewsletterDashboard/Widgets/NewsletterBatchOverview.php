<?php

namespace App\Filament\Pages\NewsletterDashboard\Widgets;

use App\Models\JobBatch;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Progress of the most recent Crypto Morning send (see SendMorningNewsletter). */
class NewsletterBatchOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $batch = JobBatch::query()->cryptoMorning()->latest('created_at')->first();

        if (! $batch) {
            return [
                Stat::make('Last send', 'Never')
                    ->description('newsletter:send-morning has not run yet')
                    ->color('gray'),
            ];
        }

        $statusLabel = match (true) {
            $batch->is_cancelled => 'Cancelled',
            $batch->is_finished => 'Finished',
            default => 'Running',
        };

        $statusColor = match (true) {
            $batch->is_cancelled => 'danger',
            $batch->is_finished && $batch->failed_jobs === 0 => 'success',
            $batch->is_finished => 'warning',
            default => 'info',
        };

        return [
            Stat::make('Last send', $batch->created_at->diffForHumans())
                ->description($batch->created_at->format('M d, Y H:i').' · batch '.substr($batch->id, 0, 8))
                ->color('gray'),

            Stat::make('Status', $statusLabel)
                ->description($batch->total_jobs.' queued · '.$batch->processed_jobs.' processed')
                ->color($statusColor),

            Stat::make('Successful', $batch->successful_jobs)
                ->description('Emails sent without error')
                ->color('success'),

            Stat::make('Failed', $batch->failed_jobs)
                ->description($batch->failed_jobs > 0 ? 'Check failed_jobs / logs' : 'None')
                ->color($batch->failed_jobs > 0 ? 'danger' : 'success'),

            Stat::make('Execution time', $batch->duration_seconds !== null ? $batch->duration_seconds.'s' : 'In progress')
                ->description($batch->is_finished ? 'Queue to finish' : 'Still running')
                ->color('gray'),
        ];
    }
}
