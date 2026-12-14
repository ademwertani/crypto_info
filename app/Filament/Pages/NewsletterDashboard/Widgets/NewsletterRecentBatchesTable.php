<?php

namespace App\Filament\Pages\NewsletterDashboard\Widgets;

use App\Models\JobBatch;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** History of Crypto Morning sends — one row per Bus::batch() run, newest first. */
class NewsletterRecentBatchesTable extends TableWidget
{
    protected static ?string $heading = 'Recent newsletter sends';

    public function table(Table $table): Table
    {
        return $table
            ->query(JobBatch::query()->cryptoMorning())
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('Batch ID')
                    ->limit(8)
                    ->fontFamily('mono')
                    ->copyable(),

                TextColumn::make('created_at')
                    ->label('Dispatched at')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),

                TextColumn::make('total_jobs')
                    ->label('Queued'),

                TextColumn::make('successful_jobs')
                    ->label('Successful')
                    ->color('success'),

                TextColumn::make('failed_jobs')
                    ->label('Failed')
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray'),

                TextColumn::make('duration_seconds')
                    ->label('Duration')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? $state.'s' : '—'),

                TextColumn::make('status')
                    ->label('Status')
                    ->state(fn (JobBatch $record): string => match (true) {
                        $record->is_cancelled => 'Cancelled',
                        $record->is_finished => 'Finished',
                        default => 'Running',
                    })
                    ->badge()
                    ->color(fn (JobBatch $record): string => match (true) {
                        $record->is_cancelled => 'danger',
                        $record->is_finished && $record->failed_jobs === 0 => 'success',
                        $record->is_finished => 'warning',
                        default => 'info',
                    }),
            ])
            ->paginated([5, 10, 25]);
    }
}
