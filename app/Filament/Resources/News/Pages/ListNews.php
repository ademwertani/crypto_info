<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use Filament\Resources\Pages\ListRecords;

class ListNews extends ListRecords
{
    protected static string $resource = NewsResource::class;

    protected function getHeaderActions(): array
    {
        // No CreateAction: rows only ever originate from app:fetch-news
        // (CryptoPanic RSS), never created by hand in the admin panel.
        return [];
    }
}
