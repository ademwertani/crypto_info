<?php

namespace Tests\Feature;

use App\Jobs\SendMorningNewsletterJob;
use App\Mail\CryptoMorningDigestMail;
use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use App\Models\Subscriber;
use App\Services\CryptoMorningDigestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CryptoMorningNewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected bool $withMarketFigures = false;

    private function fakeFearGreed(): void
    {
        Http::fake([
            'alternative.me/*' => Http::response([
                'data' => [[
                    'value' => '72',
                    'value_classification' => 'Greed',
                    'timestamp' => (string) now()->timestamp,
                ]],
            ], 200),
        ]);
    }

    private function seedCoins(): void
    {
        Cryptocurrency::create([
            'name' => 'Bitcoin', 'symbol' => 'btc', 'slug' => 'bitcoin',
            'current_price' => 65000, 'market_cap_rank' => 1,
            'price_change_percentage_24h_in_currency' => 3.5,
        ]);
        Cryptocurrency::create([
            'name' => 'Ethereum', 'symbol' => 'eth', 'slug' => 'ethereum',
            'current_price' => 3400, 'market_cap_rank' => 2,
            'price_change_percentage_24h_in_currency' => -1.2,
        ]);
        Cryptocurrency::create([
            'name' => 'Moonshot', 'symbol' => 'moon', 'slug' => 'moonshot',
            'current_price' => 0.5, 'market_cap_rank' => 50,
            'price_change_percentage_24h_in_currency' => 42.0,
        ]);
    }

    private function emptyDigest(): array
    {
        return [
            'date' => now(),
            'fearGreed' => ['fng_value' => 50, 'fng_classification' => 'Neutral'],
            'btc' => null,
            'eth' => null,
            'topGainers' => collect(),
            'topNews' => collect(),
        ];
    }

    // --- CryptoMorningDigestService -----------------------------------------

    public function test_digest_service_composes_todays_news_prices_and_fear_greed(): void
    {
        $this->fakeFearGreed();
        $this->seedCoins();

        NewsPost::create([
            'title' => 'BTC breaks out', 'slug' => 'btc-breaks-out', 'content' => '<p>...</p>',
            'category' => 'bitcoin', 'status' => 'published', 'published_at' => now(),
        ]);

        $digest = app(CryptoMorningDigestService::class)->compose();

        $this->assertSame('bitcoin', $digest['btc']->slug);
        $this->assertSame('ethereum', $digest['eth']->slug);
        $this->assertSame(72, $digest['fearGreed']['fng_value']);
        $this->assertSame('moonshot', $digest['topGainers']->first()->slug);
        $this->assertCount(1, $digest['topNews']);
        $this->assertSame('BTC breaks out', $digest['topNews']->first()->title);
    }

    public function test_digest_pads_todays_news_with_older_posts_on_a_quiet_day(): void
    {
        $this->fakeFearGreed();

        NewsPost::create([
            'title' => 'Old post', 'slug' => 'old-post', 'content' => '<p>...</p>',
            'category' => 'market', 'status' => 'published', 'published_at' => now()->subDays(3),
        ]);

        $digest = app(CryptoMorningDigestService::class)->compose();

        $this->assertCount(1, $digest['topNews']);
        $this->assertSame('Old post', $digest['topNews']->first()->title);
    }

    // --- newsletter:send-morning command --------------------------------------

    public function test_command_does_nothing_when_there_are_no_confirmed_subscribers(): void
    {
        $this->fakeFearGreed();
        Bus::fake();

        Subscriber::create(['email' => 'pending@example.com']);

        $this->artisan('newsletter:send-morning')->assertSuccessful();

        Bus::assertNothingBatched();
    }

    public function test_command_queues_one_job_per_confirmed_subscriber_only(): void
    {
        $this->fakeFearGreed();
        Bus::fake();

        $confirmed1 = Subscriber::create(['email' => 'a@example.com']);
        $confirmed1->markConfirmed();
        $confirmed2 = Subscriber::create(['email' => 'b@example.com']);
        $confirmed2->markConfirmed();

        Subscriber::create(['email' => 'c@example.com']); // still pending

        $unsubscribed = Subscriber::create(['email' => 'd@example.com']);
        $unsubscribed->markConfirmed();
        $unsubscribed->markUnsubscribed();

        $this->artisan('newsletter:send-morning')->assertSuccessful();

        Bus::assertBatched(fn ($batch) => $batch->jobs->count() === 2
            && $batch->jobs->every(fn ($job) => $job instanceof SendMorningNewsletterJob));
    }

    // --- SendMorningNewsletterJob --------------------------------------------

    public function test_job_sends_the_digest_to_a_confirmed_subscriber(): void
    {
        Mail::fake();

        $subscriber = Subscriber::create(['email' => 'jane@example.com', 'locale' => 'fr']);
        $subscriber->markConfirmed();

        (new SendMorningNewsletterJob($subscriber, $this->emptyDigest()))->handle();

        Mail::assertSent(CryptoMorningDigestMail::class, fn (CryptoMorningDigestMail $mail) => $mail->hasTo('jane@example.com'));
    }

    public function test_job_skips_sending_if_the_subscriber_unsubscribed_before_it_ran(): void
    {
        Mail::fake();

        $subscriber = Subscriber::create(['email' => 'jane@example.com']);
        $subscriber->markConfirmed();

        $job = new SendMorningNewsletterJob($subscriber, $this->emptyDigest());

        // Simulates the real-world gap between the command dispatching
        // thousands of jobs and a worker actually reaching this one.
        $subscriber->markUnsubscribed();

        $job->handle();

        Mail::assertNothingOutgoing();
    }
}
