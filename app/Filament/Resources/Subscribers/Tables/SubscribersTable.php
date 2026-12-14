<?php

namespace App\Filament\Resources\Subscribers\Tables;

use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Response;

class SubscribersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'unsubscribed' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('locale')
                    ->label('Locale')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('source')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('confirmed_at')
                    ->label('Confirmed')
                    ->dateTime('M d, Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Subscribed')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),

                TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'unsubscribed' => 'Unsubscribed',
                    ]),

                SelectFilter::make('locale')
                    ->options(array_combine(Subscriber::LOCALES, Subscriber::LOCALES)),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                // A plain synchronous CSV stream — the panel has no queued
                // export/notifications infrastructure set up, and the
                // subscriber list is small enough not to need chunked async
                // export. Exports the full list, not just the current filter.
                Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn () => Response::streamDownload(function () {
                        $handle = fopen('php://output', 'w');
                        fputcsv($handle, ['Email', 'Status', 'Locale', 'Source', 'Confirmed At', 'Subscribed At', 'IP']);

                        Subscriber::query()->orderBy('created_at')->chunk(200, function ($subscribers) use ($handle) {
                            foreach ($subscribers as $subscriber) {
                                fputcsv($handle, [
                                    $subscriber->email,
                                    $subscriber->status,
                                    $subscriber->locale,
                                    $subscriber->source,
                                    $subscriber->confirmed_at?->toDateTimeString(),
                                    $subscriber->created_at->toDateTimeString(),
                                    $subscriber->ip,
                                ]);
                            }
                        });

                        fclose($handle);
                    }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
            ]);
    }
}
