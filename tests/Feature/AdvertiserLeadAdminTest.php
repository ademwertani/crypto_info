<?php

namespace Tests\Feature;

use App\Filament\Resources\AdvertiserLeads\Pages\ListAdvertiserLeads;
use App\Models\AdvertiserLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AdvertiserLeadResource has no create/edit pages by design (leads only
 * ever originate from the public /advertise form — see ListAdvertiserLeads
 * comment) — its only interactive surfaces are the read-only ViewAction and
 * the inline status SelectColumn, neither of which had a test before.
 */
class AdvertiserLeadAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_action_shows_the_lead_details_without_allowing_edits(): void
    {
        $user = User::factory()->create();
        $lead = AdvertiserLead::create([
            'name' => 'Jane Advertiser', 'email' => 'jane@example.com',
            'company' => 'Acme Corp', 'message' => 'Interested in banner ads.',
            'status' => 'new', 'ip' => '203.0.113.7',
        ]);

        Livewire::actingAs($user)
            ->test(ListAdvertiserLeads::class)
            ->callTableAction('view', $lead)
            ->assertSuccessful();

        // Untouched — the view modal is read-only (Filament's ViewAction
        // forcibly disables the schema, see vendor ViewAction::setUp()).
        $this->assertSame('new', $lead->fresh()->status);
    }

    public function test_admin_can_triage_a_lead_status_inline_via_the_select_column(): void
    {
        $user = User::factory()->create();
        $lead = AdvertiserLead::create([
            'name' => 'Jane Advertiser', 'email' => 'jane@example.com',
            'message' => 'Interested in banner ads.', 'status' => 'new',
        ]);

        Livewire::actingAs($user)
            ->test(ListAdvertiserLeads::class)
            ->call('updateTableColumnState', 'status', (string) $lead->id, 'contacted');

        $this->assertSame('contacted', $lead->fresh()->status);
    }

    public function test_status_filter_narrows_the_list(): void
    {
        $user = User::factory()->create();
        $new = AdvertiserLead::create(['name' => 'New Lead', 'email' => 'new@example.com', 'message' => 'Msg', 'status' => 'new']);
        $closed = AdvertiserLead::create(['name' => 'Closed Lead', 'email' => 'closed@example.com', 'message' => 'Msg', 'status' => 'closed']);

        Livewire::actingAs($user)
            ->test(ListAdvertiserLeads::class)
            ->filterTable('status', 'new')
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$closed]);
    }
}
