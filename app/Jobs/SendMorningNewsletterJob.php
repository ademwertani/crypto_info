<?php

namespace App\Jobs;

use App\Mail\CryptoMorningDigestMail;
use App\Models\Subscriber;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One job per subscriber — a single slow/bounced mailbox only fails this
 * job, never the rest of the run (see newsletter:send-morning, which
 * dispatches these inside a Bus::batch()->allowFailures()).
 */
class SendMorningNewsletterJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param  array<string, mixed>  $digest
     */
    public function __construct(public Subscriber $subscriber, public array $digest) {}

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        // Re-checked here, not just at dispatch time — a subscriber can
        // unsubscribe in the (potentially long) window between the command
        // queuing thousands of jobs and a worker actually reaching this one.
        if ($this->subscriber->fresh()?->status !== 'confirmed') {
            return;
        }

        Mail::to($this->subscriber->email)
            ->locale($this->subscriber->locale)
            ->send(new CryptoMorningDigestMail($this->subscriber, $this->digest));

        Log::info('newsletter:send-morning — sent', ['subscriber_id' => $this->subscriber->id]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('newsletter:send-morning — failed', [
            'subscriber_id' => $this->subscriber->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
