<?php

namespace App\Console\Commands;

use App\Jobs\SendMorningNewsletterJob;
use App\Models\Subscriber;
use App\Services\CryptoMorningDigestService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

#[Signature('newsletter:send-morning')]
#[Description('Compose and queue the daily "Crypto Morning" digest to every confirmed subscriber')]
class SendMorningNewsletter extends Command
{
    public function handle(CryptoMorningDigestService $digestService): int
    {
        // Only confirmed — never pending (unverified) or unsubscribed. This
        // is the one query that decides who receives marketing mail at all.
        $subscribers = Subscriber::confirmed()->get();

        if ($subscribers->isEmpty()) {
            $this->info('No confirmed subscribers — nothing to send.');

            return self::SUCCESS;
        }

        // Computed once and shared by every recipient's job — the news/F&G/
        // price snapshot is identical for everyone in this run, so there's
        // no reason to hit the DB (or CoinGecko, via the cached service) a
        // second time per subscriber.
        $digest = $digestService->compose();

        $jobs = $subscribers
            ->map(fn (Subscriber $subscriber) => new SendMorningNewsletterJob($subscriber, $digest))
            ->all();

        // allowFailures() is not optional here: Bus::batch() cancels the
        // whole batch after the first job failure by default, which is
        // exactly the "one bad mailbox stops everyone else" bug this run
        // must not have.
        $batch = Bus::batch($jobs)
            ->name('crypto-morning-'.now()->toDateString())
            ->allowFailures()
            ->dispatch();

        $this->info("Queued Crypto Morning for {$subscribers->count()} confirmed subscribers (batch {$batch->id}).");
        Log::info('newsletter:send-morning — batch dispatched', [
            'batch_id' => $batch->id,
            'subscriber_count' => $subscribers->count(),
        ]);

        return self::SUCCESS;
    }
}
