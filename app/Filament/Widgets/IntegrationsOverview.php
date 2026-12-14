<?php

namespace App\Filament\Widgets;

use App\Services\IntegrationMonitor;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Whether the last call to each external API worked, and if not what the
 * API said. Filled by the calls themselves (see IntegrationMonitor): this
 * widget never calls anything. `php artisan app:check-apis` tests them all.
 */
class IntegrationsOverview extends TableWidget
{
    protected static ?string $heading = 'External APIs';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            // Always strings, never null: see ScheduledTasksOverview.
            ->records(fn () => collect(IntegrationMonitor::statuses())
                ->map(fn (array $status, string $key): array => [
                    'id' => $key,
                    'label' => $status['label'],
                    'outcome' => match ($status['ok']) {
                        true => 'working',
                        false => 'failing',
                        null => 'unused',
                    },
                    'last_success' => $status['last_success_at']?->diffForHumans() ?? 'Never',
                    'message' => $status['message'] ?? '—',
                ])
                ->values())
            ->columns([
                TextColumn::make('label')
                    ->label('Service'),

                TextColumn::make('outcome')
                    ->label('Last call')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'working' => 'Working',
                        'failing' => 'Failing',
                        'unused' => 'Not called yet',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'working' => 'success',
                        'failing' => 'danger',
                        'unused' => 'gray',
                    }),

                TextColumn::make('last_success')
                    ->label('Last success'),

                TextColumn::make('message')
                    ->label('Error')
                    ->wrap(),
            ])
            ->paginated(false);
    }
}
