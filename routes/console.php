<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every entry below logs its own output to storage/logs/schedule-*.log —
// tail those files on the server to confirm the cron is actually firing,
// independently of waiting for new content to show up in /admin.

// Refresh crypto market data every 10 minutes
Schedule::command('app:fetch-crypto-data')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-crypto-data.log'));

// Fetch latest crypto news every 30 minutes
Schedule::command('app:fetch-news')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-fetch-news.log'));

// Publish NewsPost articles from real RSS items via AI — goes live
// immediately, no manual review step (see GenerateNewsPosts).
Schedule::command('news:generate --limit=5')
    ->everyThreeHours()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-news-generate.log'));

// Draft one Blog Article per day from config/blog_pipeline.php — the
// pipeline list is finite, so this naturally stops generating once it's
// exhausted (every entry already has a matching slug).
Schedule::command('blog:generate --limit=1')
    ->daily()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-blog-generate.log'));

// Re-warm the WebP coin-logo cache daily — content-addressed by a hash of
// image_url (see CoinImageCacheService), so this is a no-op for every coin
// whose logo hasn't actually changed since the last run.
Schedule::command('images:warm-coin-cache')
    ->daily()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-warm-coin-images.log'));

// "Crypto Morning" digest — 07:00 UTC daily. This command only composes the
// digest once and queues one job per confirmed subscriber (see
// SendMorningNewsletterJob); actual delivery happens asynchronously via the
// queue worker, so this stays fast regardless of list size. withoutOverlapping
// guards against a slow previous run still queuing jobs when the next
// day's fires.
Schedule::command('newsletter:send-morning')
    ->timezone('UTC')
    ->dailyAt('07:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-newsletter-morning.log'));
