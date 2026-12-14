<?php

namespace Tests\Feature;

use App\Filament\Pages\NewsletterDashboard;
use App\Filament\Pages\NewsletterDashboard\Widgets\NewsletterBatchOverview;
use App\Filament\Pages\NewsletterDashboard\Widgets\NewsletterRecentBatchesTable;
use App\Filament\Resources\Subscribers\Widgets\SubscriberStatsOverview;
use App\Models\JobBatch;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class NewsletterDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * job_batches.{created_at,finished_at,cancelled_at} are raw Unix
     * integers in the framework's own schema (see JobBatch) — inserted
     * directly via the query builder so the write path matches exactly
     * what Illuminate\Bus\DatabaseBatchRepository does in production,
     * rather than going through Eloquent's attribute handling.
     */
    private function makeBatch(array $overrides = []): JobBatch
    {
        $attributes = array_merge([
            'id' => (string) Str::uuid(),
            'name' => 'crypto-morning-'.now()->toDateString(),
            'total_jobs' => 10,
            'pending_jobs' => 0,
            'failed_jobs' => 2,
            'failed_job_ids' => json_encode([]),
            'options' => null,
            'cancelled_at' => null,
            'created_at' => now()->subMinutes(5)->getTimestamp(),
            'finished_at' => now()->getTimestamp(),
        ], $overrides);

        JobBatch::query()->getConnection()->table('job_batches')->insert($attributes);

        return JobBatch::query()->findOrFail($attributes['id']);
    }

    public function test_guests_are_redirected_away_from_the_dashboard(): void
    {
        $this->get('/admin/newsletter-dashboard')->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_can_view_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/newsletter-dashboard')
            ->assertOk()
            ->assertSee('Newsletter Report');
    }

    public function test_subscriber_stats_widget_reports_every_status_without_manual_sql(): void
    {
        $user = User::factory()->create();

        Subscriber::create(['email' => 'confirmed@example.com', 'locale' => 'en', 'status' => 'confirmed', 'confirmed_at' => now()]);
        Subscriber::create(['email' => 'pending@example.com', 'locale' => 'en', 'status' => 'pending']);
        Subscriber::create(['email' => 'gone1@example.com', 'locale' => 'en', 'status' => 'unsubscribed']);
        Subscriber::create(['email' => 'gone2@example.com', 'locale' => 'en', 'status' => 'unsubscribed']);

        Livewire::actingAs($user)
            ->test(SubscriberStatsOverview::class)
            ->assertSee('Total subscribers')
            ->assertSee('4')
            ->assertSee('Unsubscribed')
            ->assertSee('2');
    }

    public function test_batch_overview_shows_never_sent_when_no_batch_exists(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(NewsletterBatchOverview::class)
            ->assertSee('Never');
    }

    public function test_batch_overview_shows_latest_batch_metrics(): void
    {
        $user = User::factory()->create();

        $this->makeBatch([
            'total_jobs' => 50,
            'pending_jobs' => 0,
            'failed_jobs' => 3,
            'created_at' => now()->subMinutes(10)->getTimestamp(),
            'finished_at' => now()->subMinutes(9)->getTimestamp(),
        ]);

        Livewire::actingAs($user)
            ->test(NewsletterBatchOverview::class)
            ->assertSee('Finished')
            ->assertSee('47') // successful = total - failed
            ->assertSee('3')  // failed
            ->assertSee('60s'); // duration
    }

    public function test_batch_overview_ignores_batches_from_other_jobs(): void
    {
        $user = User::factory()->create();

        // A batch dispatched by some unrelated feature must never leak into
        // the newsletter report — only "crypto-morning-*" batches count.
        $this->makeBatch(['name' => 'unrelated-batch', 'total_jobs' => 999]);

        Livewire::actingAs($user)
            ->test(NewsletterBatchOverview::class)
            ->assertSee('Never');
    }

    public function test_recent_batches_table_lists_crypto_morning_batches_only(): void
    {
        $user = User::factory()->create();

        $this->makeBatch(['name' => 'crypto-morning-2026-07-20', 'total_jobs' => 12, 'failed_jobs' => 0]);
        $this->makeBatch(['name' => 'some-other-feature-batch', 'total_jobs' => 500, 'failed_jobs' => 0]);

        Livewire::actingAs($user)
            ->test(NewsletterRecentBatchesTable::class)
            ->assertCanSeeTableRecords(JobBatch::query()->cryptoMorning()->get())
            ->assertCanNotSeeTableRecords(JobBatch::query()->where('name', 'some-other-feature-batch')->get());
    }

    public function test_dashboard_is_registered_in_admin_navigation(): void
    {
        $this->assertSame('Newsletter Report', NewsletterDashboard::getNavigationLabel());
    }

    /**
     * End-to-end check against the real write path: runs the actual
     * newsletter:send-morning command (no Bus::fake()) so Laravel's own
     * DatabaseBatchRepository writes the job_batches row, then confirms
     * the JobBatch model + widgets read that real row correctly — not just
     * rows this test file hand-inserted.
     */
    public function test_dashboard_reflects_a_real_batch_produced_by_the_send_morning_command(): void
    {
        Mail::fake();
        Http::fake([
            'alternative.me/*' => Http::response(['data' => [[
                'value' => '50', 'value_classification' => 'Neutral', 'timestamp' => (string) now()->timestamp,
            ]]], 200),
        ]);

        $subscriber = Subscriber::create(['email' => 'real-batch@example.com']);
        $subscriber->markConfirmed();

        $this->artisan('newsletter:send-morning')->assertSuccessful();

        $batch = JobBatch::query()->cryptoMorning()->latest('created_at')->first();

        $this->assertNotNull($batch, 'expected a real job_batches row after running the command without Bus::fake()');
        $this->assertSame(1, $batch->total_jobs);
        $this->assertSame(0, $batch->failed_jobs);
        $this->assertTrue($batch->is_finished, 'sync queue should finish the batch inline');
        $this->assertSame(1, $batch->successful_jobs);
        $this->assertNotNull($batch->duration_seconds);

        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(NewsletterBatchOverview::class)
            ->assertSee('Finished')
            ->assertSee('1'); // successful count
    }
}
