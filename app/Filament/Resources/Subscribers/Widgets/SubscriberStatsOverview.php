<?php

namespace App\Filament\Resources\Subscribers\Widgets;

use App\Models\Subscriber;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SubscriberStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = Subscriber::count();
        $confirmed = Subscriber::confirmed()->count();
        $pending = Subscriber::pending()->count();
        $unsubscribed = Subscriber::unsubscribed()->count();

        // Of everyone who ever completed step one (pending + confirmed +
        // unsubscribed all started there) — not of total rows, which would
        // make the rate look worse the longer the list churns.
        $everStartedOptIn = $confirmed + $pending + $unsubscribed;
        $confirmationRate = $everStartedOptIn > 0
            ? round($confirmed / $everStartedOptIn * 100, 1)
            : 0;

        return [
            Stat::make('Total subscribers', $total)
                ->description('All-time rows, every status'),

            Stat::make('Confirmed', $confirmed)
                ->description('Eligible to receive marketing sends')
                ->color('success'),

            Stat::make('Pending confirmation', $pending)
                ->description($pending > 0 ? 'Awaiting the double opt-in click' : 'All caught up')
                ->color($pending > 0 ? 'warning' : 'success'),

            Stat::make('Unsubscribed', $unsubscribed)
                ->description('Opted out — excluded from all sends')
                ->color($unsubscribed > 0 ? 'danger' : 'gray'),

            Stat::make('Confirmation rate', $confirmationRate.'%')
                ->description('Confirmed vs. everyone who started opt-in')
                ->color($confirmationRate >= 50 ? 'success' : 'warning'),
        ];
    }
}
