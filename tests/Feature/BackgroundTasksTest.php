<?php

namespace Tests\Feature;

use App\Filament\Widgets\IntegrationsOverview;
use App\Filament\Widgets\ScheduledTasksOverview;
use App\Mail\CryptoMorningDigestMail;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\IntegrationMonitor;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/** What runs without anyone watching, and how /admin shows that it stopped. */
class BackgroundTasksTest extends TestCase
{
    use RefreshDatabase;

    private function scheduled(string $command): Event
    {
        $event = collect(app(Schedule::class)->events())->first(fn (Event $event): bool => str_contains((string) $event->command, $command));

        $this->assertNotNull($event, "{$command} is not scheduled.");

        return $event;
    }

    public function test_every_automatic_task_is_scheduled_and_cannot_block_itself_for_a_day(): void
    {
        foreach ([
            'app:fetch-crypto-data' => '*/10 * * * *',
            'app:fetch-news' => '*/30 * * * *',
            'news:generate' => '10 */3 * * *',
            'blog:generate' => '40 0 * * *',
            'images:warm-coin-cache' => '0 0 * * *',
            'newsletter:send-morning' => '0 7 * * *',
            'queue:work' => '* * * * *',
        ] as $command => $expression) {
            $event = $this->scheduled($command);

            $this->assertSame($expression, $event->expression, $command);
            $this->assertTrue($event->withoutOverlapping, $command);
            $this->assertLessThanOrEqual(120, $event->expiresAt, $command);
        }
    }

    public function test_the_cron_job_works_the_queue_only_when_jobs_are_queued(): void
    {
        config(['queue.default' => 'sync']);
        $this->assertFalse($this->scheduled('queue:work')->filtersPass(app()));

        config(['queue.default' => 'database']);
        $this->assertTrue($this->scheduled('queue:work')->filtersPass(app()));
    }

    /** @return array<int, Subscriber> */
    private function subscribers(): array
    {
        return array_map(fn (string $name): Subscriber => Subscriber::create([
            'email' => "{$name}@example.com", 'status' => 'confirmed', 'locale' => 'en',
            'confirmation_token' => str_repeat($name[0], 64), 'unsubscribe_token' => str_repeat($name[1], 64),
        ]), ['anna', 'bert', 'cleo']);
    }

    /** Without a worker, one refused address used to end the run for everyone after it. */
    public function test_one_failing_address_does_not_stop_the_newsletter_on_the_sync_queue(): void
    {
        config(['queue.default' => 'sync']);
        $this->subscribers();
        $sent = [];

        $this->refuse('bert@example.com', $sent);

        $this->artisan('newsletter:send-morning')->assertSuccessful();

        $this->assertSame(['anna@example.com', 'cleo@example.com'], $sent);
        $this->assertSame(1, (int) DB::table('job_batches')->sole()->failed_jobs);
    }

    /** The mail used to be queued a second time: the batch counted it as delivered, and nothing retried it. */
    public function test_a_mail_the_server_refuses_is_retried_and_then_counted_as_failed(): void
    {
        config(['queue.default' => 'database']);
        $this->subscribers();
        $sent = [];
        $this->refuse('bert@example.com', $sent);

        $this->artisan('newsletter:send-morning')->assertSuccessful();

        foreach ([0, 1, 5] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();
        }

        $this->assertSame(['anna@example.com', 'cleo@example.com'], $sent);
        $this->assertSame(3, $this->refused);
        $this->assertSame(1, (int) DB::table('job_batches')->sole()->failed_jobs);
    }

    private int $refused = 0;

    /** @param array<int, string> $sent */
    private function refuse(string $address, array &$sent): void
    {
        Mail::shouldReceive('to')->andReturnUsing(function (string $email) use ($address, &$sent) {
            $mail = \Mockery::mock();
            $mail->shouldReceive('locale')->andReturnSelf();
            $mail->shouldReceive('sendNow')->with(\Mockery::type(CryptoMorningDigestMail::class))->andReturnUsing(function () use ($email, $address, &$sent) {
                if ($email === $address) {
                    $this->refused++;

                    throw new \RuntimeException('550 No such user');
                }

                $sent[] = $email;
            });

            return $mail;
        });
    }

    public function test_the_newsletter_is_queued_and_then_sent_by_the_worker(): void
    {
        config(['queue.default' => 'database']);
        Mail::fake();
        $this->subscribers();

        $this->artisan('newsletter:send-morning')->assertSuccessful();
        Mail::assertNothingSent();
        $this->assertSame(3, Queue::connection('database')->size());

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        Mail::assertSent(CryptoMorningDigestMail::class, 3);
        $this->assertSame(0, Queue::connection('database')->size());
    }

    public function test_a_task_that_stopped_running_is_shown_as_late(): void
    {
        ScheduledTaskMonitor::record('app:fetch-news', 0);
        ScheduledTaskMonitor::record('seo:audit', 0);
        $this->assertFalse(ScheduledTaskMonitor::statuses()['app:fetch-news']['late']);

        $this->travel(2)->hours();

        $this->assertTrue(ScheduledTaskMonitor::statuses()['app:fetch-news']['late']);
        $this->assertFalse(ScheduledTaskMonitor::statuses()['seo:audit']['late'], 'This one is only run by hand.');

        Livewire::actingAs(User::factory()->create())
            ->test(ScheduledTasksOverview::class)
            ->assertSee('Late — is the cron job running?');
    }

    public function test_the_result_of_a_task_is_shown_without_secrets(): void
    {
        ScheduledTaskMonitor::describe('news:generate', '0 published. Stopped: Groq answered 401: Invalid API Key gsk_abcdef123456');
        ScheduledTaskMonitor::record('news:generate', 1);

        Livewire::actingAs(User::factory()->create())
            ->test(ScheduledTasksOverview::class)
            ->assertSee('0 published. Stopped: Groq answered 401')
            ->assertDontSee('abcdef123456');
    }

    public function test_the_dashboard_shows_which_api_is_failing_and_why(): void
    {
        IntegrationMonitor::success('coingecko');
        IntegrationMonitor::failure('groq', 'Groq answered 404: The model does not exist.');

        Livewire::actingAs(User::factory()->create())
            ->test(IntegrationsOverview::class)
            ->assertSee('CoinGecko — prices and market data')
            ->assertSee('Working')
            ->assertSee('Failing')
            ->assertSee('Groq answered 404: The model does not exist.')
            ->assertSee('Not called yet');
    }

    /** 36,629 identical lines in the live log hid everything else. */
    public function test_a_lasting_failure_is_logged_once_an_hour(): void
    {
        Log::spy();

        foreach (range(1, 20) as $i) {
            IntegrationMonitor::failure('groq', 'Groq answered 500.');
        }

        Log::shouldHaveReceived('error')->once();

        $this->travel(61)->minutes();
        IntegrationMonitor::failure('groq', 'Groq answered 500.');
        Log::shouldHaveReceived('error')->twice();
    }
}
