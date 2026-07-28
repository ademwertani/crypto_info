<?php

namespace Tests\Feature;

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * RedirectResource had zero admin-UI test coverage before this file —
 * tests/Feature/RedirectTest.php only exercises App\Models\Redirect
 * directly (chain-prevention, public 404->redirect resolution). This
 * covers the Filament CRUD surface itself.
 */
class RedirectAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_away_from_the_admin_panel(): void
    {
        $this->get('/admin/redirects')->assertRedirect('/admin/login');
    }

    public function test_authenticated_user_can_view_the_redirects_list(): void
    {
        $user = User::factory()->create();

        Redirect::create(['from_path' => 'guides/old-slug', 'to_path' => 'guides/new-slug']);

        $this->actingAs($user)
            ->get('/admin/redirects')
            ->assertOk()
            ->assertSee('guides/old-slug')
            ->assertSee('guides/new-slug');
    }

    public function test_admin_can_create_a_redirect(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateRedirect::class)
            ->fillForm([
                'from_path' => 'guides/how-to-buy-bitcoin-a-complete-beginners-guide',
                'to_path' => 'guides/how-to-buy-bitcoin-in-2026',
                'status_code' => 301,
                'reason' => 'Retitled during the buy-assets cluster launch',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('redirects', [
            'from_path' => 'guides/how-to-buy-bitcoin-a-complete-beginners-guide',
            'to_path' => 'guides/how-to-buy-bitcoin-in-2026',
            'status_code' => 301,
        ]);
    }

    public function test_creating_a_self_redirect_surfaces_a_form_error_not_a_crash(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateRedirect::class)
            ->fillForm([
                'from_path' => 'guides/same',
                'to_path' => 'guides/same',
                'status_code' => 301,
            ])
            ->call('create')
            ->assertHasErrors(['to_path']);

        $this->assertDatabaseCount('redirects', 0);
    }

    public function test_creating_a_redirect_whose_from_path_is_already_a_target_surfaces_a_form_error(): void
    {
        $user = User::factory()->create();
        Redirect::create(['from_path' => 'guides/a', 'to_path' => 'guides/b']);

        // Would create a chain: a -> b -> c. Existing redirect already
        // points TO "guides/b", so App\Models\Redirect::booted() throws
        // ValidationException::withMessages(['from_path' => ...]) here —
        // this must surface as a normal form error through the Filament
        // create flow, not a 500 (see App\Models\Redirect for which of its
        // two chain checks fires first for this direction).
        Livewire::actingAs($user)
            ->test(CreateRedirect::class)
            ->fillForm([
                'from_path' => 'guides/b',
                'to_path' => 'guides/c',
                'status_code' => 301,
            ])
            ->call('create')
            ->assertHasErrors(['from_path']);

        $this->assertDatabaseCount('redirects', 1);
    }

    public function test_creating_a_redirect_whose_to_path_is_itself_redirected_surfaces_a_form_error(): void
    {
        $user = User::factory()->create();
        Redirect::create(['from_path' => 'guides/b', 'to_path' => 'guides/c']);

        // Would create a chain: a -> b -> c, the other direction — "guides/b"
        // is itself a redirect source, so booted() throws on 'to_path'.
        Livewire::actingAs($user)
            ->test(CreateRedirect::class)
            ->fillForm([
                'from_path' => 'guides/a',
                'to_path' => 'guides/b',
                'status_code' => 301,
            ])
            ->call('create')
            ->assertHasErrors(['to_path']);

        $this->assertDatabaseCount('redirects', 1);
    }

    public function test_admin_can_edit_a_redirect(): void
    {
        $user = User::factory()->create();
        $redirect = Redirect::create(['from_path' => 'guides/old', 'to_path' => 'guides/new']);

        Livewire::actingAs($user)
            ->test(EditRedirect::class, ['record' => $redirect->getKey()])
            ->fillForm(['to_path' => 'guides/newer'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('guides/newer', $redirect->fresh()->to_path);
    }

    public function test_admin_can_delete_a_redirect(): void
    {
        $user = User::factory()->create();
        $redirect = Redirect::create(['from_path' => 'guides/old', 'to_path' => 'guides/new']);

        Livewire::actingAs($user)
            ->test(EditRedirect::class, ['record' => $redirect->getKey()])
            ->callAction('delete');

        $this->assertModelMissing($redirect);
    }

    public function test_status_code_filter_narrows_the_list(): void
    {
        $user = User::factory()->create();
        Redirect::create(['from_path' => 'guides/permanent', 'to_path' => 'guides/dest-a', 'status_code' => 301]);
        Redirect::create(['from_path' => 'guides/temporary', 'to_path' => 'guides/dest-b', 'status_code' => 302]);

        Livewire::actingAs($user)
            ->test(ListRedirects::class)
            ->filterTable('status_code', 302)
            ->assertCanSeeTableRecords(Redirect::where('status_code', 302)->get())
            ->assertCanNotSeeTableRecords(Redirect::where('status_code', 301)->get());
    }
}
