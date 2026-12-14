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

        try {
            // Not send(): that only queues the mail once more. This job would
            // count as delivered before the mail server was even contacted,
            // and the retries above would never be used.
            Mail::to($this->subscriber->email)
                ->locale($this->subscriber->locale)
                ->sendNow(new CryptoMorningDigestMail($this->subscriber, $this->digest));
        } catch (Throwable $e) {
            // Without a worker (QUEUE_CONNECTION=sync) nothing retries, and
            // an exception would also stop the loop that runs the jobs of
            // everyone after this subscriber.
            if ($this->job?->getConnectionName() === 'sync') {
                $this->fail($e);

                return;
            }

            throw $e;
        }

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
