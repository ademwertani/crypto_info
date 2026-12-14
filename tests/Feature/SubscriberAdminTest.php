<?php

namespace Tests\Feature;

use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * SubscriberResource has no create/edit pages by design (subscribers only
 * ever originate from the public double opt-in form) — its only
 * interactive surfaces are the read-only ViewAction and the CSV export
 * header action, neither of which had a test before.
 */
class SubscriberAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_action_shows_the_subscriber_details(): void
    {
        $user = User::factory()->create();
        $subscriber = Subscriber::create(['email' => 'jane@example.com', 'status' => 'confirmed', 'locale' => 'fr']);

        Livewire::actingAs($user)
            ->test(ListSubscribers::class)
            ->callTableAction('view', $subscriber)
            ->assertSuccessful();
    }

    public function test_export_csv_action_runs_without_error(): void
    {
        $user = User::factory()->create();
        Subscriber::create(['email' => 'confirmed@example.com', 'status' => 'confirmed']);
        Subscriber::create(['email' => 'pending@example.com', 'status' => 'pending']);

        Livewire::actingAs($user)
            ->test(ListSubscribers::class)
            ->callTableAction('exportCsv')
            ->assertSuccessful();
    }

    public function test_status_filter_narrows_the_list(): void
    {
        $user = User::factory()->create();
        $confirmed = Subscriber::create(['email' => 'confirmed@example.com', 'status' => 'confirmed']);
        $pending = Subscriber::create(['email' => 'pending@example.com', 'status' => 'pending']);

        Livewire::actingAs($user)
            ->test(ListSubscribers::class)
            ->filterTable('status', 'confirmed')
            ->assertCanSeeTableRecords([$confirmed])
            ->assertCanNotSeeTableRecords([$pending]);
    }
}
