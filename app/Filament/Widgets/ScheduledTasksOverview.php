<?php

namespace App\Filament\Widgets;

use App\Services\ScheduledTaskMonitor;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * "Did it run, when, did it succeed" for the 8 scheduled/manual commands
 * that have no other admin-UI visibility — see ScheduledTaskMonitor and
 * App\Listeners\RecordScheduledTaskStatus. newsletter:send-morning is
 * deliberately not listed here: it already has its own, richer tracking
 * via a real Bus::batch() on the Newsletter Report page.
 */
class ScheduledTasksOverview extends TableWidget
{
    protected static ?string $heading = 'Scheduled & background tasks';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            // Outcome/last-run text are pre-computed into always-non-blank
            // strings here (never a raw null) — a null-state column would
            // never reach formatStateUsing at all, since Filament shows the
            // column placeholder instead of calling the formatter whenever
            // the raw state is blank.
            ->records(fn () => collect(ScheduledTaskMonitor::statuses())
                ->map(fn (array $status, string $command): array => [
                    'id' => $command,
                    'command' => $command,
                    'label' => $status['label'],
                    'last_run' => $status['finished_at']?->diffForHumans() ?? 'Never',
                    'last_run_exact' => $status['finished_at']?->format('M d, Y H:i'),
                    'outcome' => match (true) {
                        $status['success'] === null => 'never',
                        $status['late'] => 'late',
                        $status['success'] => 'success',
                        default => 'failed',
                    },
                    'message' => $status['message'] ?? '—',
                ])
                ->values())
            ->columns([
                TextColumn::make('label')
                    ->label('Task'),

                TextColumn::make('command')
                    ->label('Command')
                    ->fontFamily('mono')
                    ->color('gray'),

                TextColumn::make('last_run')
                    ->label('Last run')
                    ->description(fn (array $record): ?string => $record['last_run_exact']),

                TextColumn::make('outcome')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'success' => 'Success',
                        'failed' => 'Failed',
                        'late' => 'Late — is the cron job running?',
                        'never' => 'Never run',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'failed', 'late' => 'danger',
                        'never' => 'gray',
                    }),

                TextColumn::make('message')
                    ->label('Result')
                    ->wrap(),
            ])
            ->paginated(false);
    }
}
