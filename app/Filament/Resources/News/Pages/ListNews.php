<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use App\Services\NewsImportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListNews extends ListRecords
{
    protected static string $resource = NewsResource::class;

    protected function getHeaderActions(): array
    {
        // No CreateAction: rows only ever originate from the RSS feeds,
        // never created by hand in the admin panel.
        return [
            Action::make('fetchFeeds')
                ->label('Fetch feeds now')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (NewsImportService $importer) {
                    $result = $importer->import();
                    $errors = $result['feed_errors'];

                    Notification::make()
                        ->title($result['new']->count().' new items imported')
                        ->body($errors === [] ? null : collect($errors)->map(fn (string $error, string $source): string => "{$source}: {$error}")->implode(' '))
                        ->status($errors === [] ? 'success' : 'warning')
                        ->send();
                }),
        ];
    }
}
