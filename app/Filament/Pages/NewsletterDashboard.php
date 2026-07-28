<?php

namespace App\Filament\Pages;

use App\Filament\Pages\NewsletterDashboard\Widgets\NewsletterBatchOverview;
use App\Filament\Pages\NewsletterDashboard\Widgets\NewsletterRecentBatchesTable;
use App\Filament\Resources\Subscribers\Widgets\SubscriberStatsOverview;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Standalone report page (not the main admin Dashboard — that keeps its
 * existing widgets untouched). Reuses the subscriber counts widget already
 * shown on /admin/subscribers so those numbers aren't computed twice.
 */
class NewsletterDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?string $navigationLabel = 'Newsletter Report';

    protected static ?string $title = 'Newsletter Report';

    protected static ?int $navigationSort = 20;

    protected function getHeaderWidgets(): array
    {
        return [
            SubscriberStatsOverview::class,
            NewsletterBatchOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    protected function getFooterWidgets(): array
    {
        return [
            NewsletterRecentBatchesTable::class,
        ];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
