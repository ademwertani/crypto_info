<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every entry below logs its own output to storage/logs/schedule-*.log —
// tail those files on the server to confirm the cron is actually firing,
// independently of waiting for new content to show up in /admin. The
// dashboard there also lists the last run and result of each task.
//
// withoutOverlapping() always gets a number of minutes: that is how long a
// run killed halfway (shared hosting does that) can block the next ones.
// Laravel's default would be 24 hours.

// Refresh crypto market data every 10 minutes
Schedule::command('app:fetch-crypto-data')
    ->everyTenMinutes()
    ->withoutOverlapping(15)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-crypto-data.log'));

// Fetch latest crypto news every 30 minutes
Schedule::command('app:fetch-news')
    ->everyThirtyMinutes()
    ->withoutOverlapping(15)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-fetch-news.log'));

// Write NewsPost articles from imported RSS items via AI. Those that pass
// every check against their source go live, the others wait as drafts in
// /admin (see NewsPipelineService). Ten minutes past the hour, so it never
// reads the feeds at the same moment as app:fetch-news.
Schedule::command('news:generate --limit=5')
    ->everyThreeHours(10)
    ->withoutOverlapping(60)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-news-generate.log'));

// Draft one Blog Article per day from config/blog_pipeline.php — the
// pipeline list is finite, so this naturally stops generating once it's
// exhausted (every entry already has a matching slug).
Schedule::command('blog:generate --limit=1')
    ->dailyAt('00:40')
    ->withoutOverlapping(60)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-blog-generate.log'));

// Re-warm the WebP coin-logo cache daily — content-addressed by a hash of
// image_url (see CoinImageCacheService), so this is a no-op for every coin
// whose logo hasn't actually changed since the last run.
Schedule::command('images:warm-coin-cache')
    ->daily()
    ->withoutOverlapping(120)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-warm-coin-images.log'));

// "Crypto Morning" digest — 07:00 UTC daily. This command only composes the
// digest once and queues one job per confirmed subscriber (see
// SendMorningNewsletterJob); actual delivery happens asynchronously via the
// queue worker below, so this stays fast regardless of list size.
// withoutOverlapping guards against a slow previous run still queuing jobs
// when the next day's fires.
Schedule::command('newsletter:send-morning')
    ->timezone('UTC')
    ->dailyAt('07:00')
    ->withoutOverlapping(120)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/schedule-newsletter-morning.log'));

// Shared hosting can't keep a queue worker running, so the same cron starts
// one every minute that ends when the queue is empty. Not needed when jobs
// run at once (QUEUE_CONNECTION=sync, the local default).
// No output file: it would say "nothing to do" 1,440 times a day. Failed jobs
// are in laravel.log and on the Newsletter page of /admin. A mail that fails
// is tried twice more; jobs that say otherwise themselves keep their own rule.
Schedule::command('queue:work --stop-when-empty --max-time=300 --tries=3 --backoff=60 --quiet')
    ->everyMinute()
    ->when(fn (): bool => in_array(config('queue.default'), ['database', 'redis'], true))
    ->withoutOverlapping(10)
    ->runInBackground();
