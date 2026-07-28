<?php

namespace App\Providers;

use App\Listeners\RecordScheduledTaskStatus;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // No bindings to register — services are auto-discovered
    }

    public function boot(): void
    {
        // Prevents "key too long" errors on MySQL < 8.0 with utf8mb4
        Builder::defaultStringLength(191);

        // No EventServiceProvider in this app (Laravel 11+ skeleton), so
        // this isn't auto-wired like in classic apps — without it, Fortify
        // registering a new Member would never trigger a verification
        // email. Member::sendEmailVerificationNotification() is overridden
        // to send the app's own themed mail instead of Laravel's default.
        Event::listen(Registered::class, SendEmailVerificationNotification::class);

        // Lightweight "last run" tracking for scheduled commands with no
        // other admin-UI visibility — see App\Services\ScheduledTaskMonitor
        // and the ScheduledTasksOverview widget.
        Event::listen(CommandFinished::class, RecordScheduledTaskStatus::class);
    }
}
