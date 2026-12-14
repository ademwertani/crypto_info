<?php

namespace Tests\Feature;

use App\Filament\Widgets\ScheduledTasksOverview;
use App\Listeners\RecordScheduledTaskStatus;
use App\Models\User;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Laravel deliberately does not re-route Symfony console events to
 * CommandStarting/CommandFinished while running unit tests (see
 * Illuminate\Foundation\Console\Kernel::__construct — guarded by
 * `! $this->app->runningUnitTests()`), so $this->artisan(...) never fires
 * App\Listeners\RecordScheduledTaskStatus the way a real scheduled/CLI run
 * does. These tests exercise the listener and the widget directly instead
 * of trying to force that framework guard open — the real dispatch wiring
 * itself (Illuminate\Foundation\Console\Kernel::rerouteSymfonyCommandEvents,
 * called from app->booted() outside of tests) was verified by reading
 * Laravel's source rather than by a flaky, Artisan-instance-order-dependent
 * test.
 */
class ScheduledTaskMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_untracked_commands_report_never_run_by_default(): void
    {
        $statuses = ScheduledTaskMonitor::statuses();

        $this->assertArrayHasKey('app:fetch-crypto-data', $statuses);
        $this->assertNull($statuses['app:fetch-crypto-data']['success']);
        $this->assertNull($statuses['app:fetch-crypto-data']['finished_at']);
    }

    public function test_listener_records_a_tracked_command_as_successful(): void
    {
        (new RecordScheduledTaskStatus())->handle(new CommandFinished(
            'images:warm-coin-cache',
            new \Symfony\Component\Console\Input\ArrayInput([]),
            new \Symfony\Component\Console\Output\NullOutput(),
            0,
        ));

        $status = ScheduledTaskMonitor::statuses()['images:warm-coin-cache'];

        $this->assertTrue($status['success']);
        $this->assertSame(0, $status['exit_code']);
        $this->assertNotNull($status['finished_at']);
    }

    public function test_listener_ignores_untracked_commands(): void
    {
        (new RecordScheduledTaskStatus())->handle(new CommandFinished(
            'route:list',
            new \Symfony\Component\Console\Input\ArrayInput([]),
            new \Symfony\Component\Console\Output\NullOutput(),
            0,
        ));

        $this->assertNull(Cache::get('scheduled_task_status:route:list'));
    }

    public function test_widget_shows_never_run_for_a_command_with_no_recorded_status(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ScheduledTasksOverview::class)
            ->assertSee('Never run');
    }

    public function test_widget_reflects_a_recorded_run(): void
    {
        $user = User::factory()->create();

        ScheduledTaskMonitor::record('images:warm-coin-cache', 0);

        Livewire::actingAs($user)
            ->test(ScheduledTasksOverview::class)
            ->assertSee('Warm coin image cache')
            ->assertSee('Success');
    }

    public function test_widget_is_registered_on_the_main_admin_dashboard(): void
    {
        $user = User::factory()->create();

        // Widgets are lazy-loaded by default (see Filament\Support\Concerns
        // \CanBeLazy) — a plain GET only renders a loading placeholder, not
        // the widget's actual content, so this only asserts the page loads
        // (same approach as AdminNavigationTest::test_dashboard_loads_with_
        // the_site_overview_widget). The widget's real content is covered
        // directly above via Livewire::test(ScheduledTasksOverview::class).
        $this->actingAs($user)->get('/admin')->assertOk();

        $this->assertContains(ScheduledTasksOverview::class, \Filament\Facades\Filament::getWidgets());
    }
}
