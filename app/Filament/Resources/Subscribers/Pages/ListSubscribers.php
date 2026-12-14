<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Resources\Subscribers\Widgets\SubscriberStatsOverview;
use Filament\Resources\Pages\ListRecords;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        // No CreateAction: subscribers only ever originate from the public
        // newsletter signup form, never created by hand in the admin panel.
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SubscriberStatsOverview::class,
        ];
    }
}
