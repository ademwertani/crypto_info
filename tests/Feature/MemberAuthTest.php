<?php

namespace Tests\Feature;

use App\Mail\Member\ResetMemberPasswordMail;
use App\Mail\Member\VerifyMemberEmailMail;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'password' => 'correct-horse-battery-staple',
            'password_confirmation' => 'correct-horse-battery-staple',
        ], $overrides);
    }

    public function test_visitor_can_register_and_is_logged_in_as_an_unverified_member(): void
    {
        Mail::fake();

        $response = $this->post('/register', $this->validRegistration());

        $response->assertRedirect('/account');
        $this->assertDatabaseHas('members', ['email' => 'jane@example.com']);

        $member = Member::where('email', 'jane@example.com')->firstOrFail();
        $this->assertNull($member->email_verified_at);
        $this->assertAuthenticatedAs($member, 'member');

        Mail::assertQueued(VerifyMemberEmailMail::class, fn (VerifyMemberEmailMail $mail) => $mail->hasTo($member->email));
    }

    public function test_registration_requires_a_confirmed_password(): void
    {
        $response = $this->post('/register', $this->validRegistration([
            'password_confirmation' => 'does-not-match',
        ]));

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseCount('members', 0);
    }

    public function test_visitor_can_verify_email_via_the_signed_link(): void
    {
        Mail::fake();
        $member = Member::factory()->unverified()->create();

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $member->getKey(), 'hash' => sha1($member->email)]
        );

        $response = $this->actingAs($member, 'member')->get($verifyUrl);

        $response->assertRedirect();
        $this->assertNotNull($member->fresh()->email_verified_at);
    }

    public function test_unverified_member_can_resend_the_verification_email(): void
    {
        Mail::fake();
        $member = Member::factory()->unverified()->create();

        $response = $this->actingAs($member, 'member')->post('/email/verification-notification');

        $response->assertRedirect();
        Mail::assertQueued(VerifyMemberEmailMail::class);
    }

    public function test_member_can_log_in_with_correct_credentials(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('correct-horse-battery-staple')]);

        $response = $this->post('/login', [
            'email' => $member->email,
            'password' => 'correct-horse-battery-staple',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticatedAs($member, 'member');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('correct-horse-battery-staple')]);

        $response = $this->post('/login', [
            'email' => $member->email,
            'password' => 'totally-wrong',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('member');
    }

    public function test_login_is_rate_limited(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('correct-horse-battery-staple')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $member->email, 'password' => 'wrong'])
                ->assertStatus(302);
        }

        $sixth = $this->post('/login', ['email' => $member->email, 'password' => 'wrong']);
        $sixth->assertStatus(429);
    }

    public function test_member_can_request_a_password_reset_link(): void
    {
        Mail::fake();
        $member = Member::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $member->email]);

        $response->assertRedirect();
        Mail::assertQueued(ResetMemberPasswordMail::class, fn (ResetMemberPasswordMail $mail) => $mail->hasTo($member->email));
    }

    public function test_member_can_reset_password_with_a_valid_token(): void
    {
        Mail::fake();
        $member = Member::factory()->create();

        $this->post('/forgot-password', ['email' => $member->email]);

        $sentMail = null;
        Mail::assertQueued(ResetMemberPasswordMail::class, function (ResetMemberPasswordMail $mail) use (&$sentMail) {
            $sentMail = $mail;

            return true;
        });

        // resetUrl is "/reset-password/{token}?email=...": the token is a
        // path segment, not a query parameter — route('password.reset', [...])
        // only appends the extra 'email' key as a query string.
        $token = (string) preg_replace('#^.*/reset-password/([^/?]+).*$#', '$1', $sentMail->resetUrl);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $member->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Hash::check('brand-new-password', $member->fresh()->password));
    }

    public function test_guests_are_redirected_to_login_when_visiting_the_account_page(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_member_can_view_their_account_page(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')
            ->get('/account')
            ->assertOk()
            ->assertSee($member->email);
    }

    public function test_member_can_update_their_profile_and_locale(): void
    {
        $member = Member::factory()->create(['name' => 'Old Name', 'locale' => 'en']);

        $response = $this->actingAs($member, 'member')->put('/user/profile-information', [
            'name' => 'New Name',
            'email' => $member->email,
            'locale' => 'fr',
        ]);

        $response->assertRedirect();
        $member->refresh();
        $this->assertSame('New Name', $member->name);
        $this->assertSame('fr', $member->locale);
    }

    public function test_changing_email_requires_re_verification(): void
    {
        Mail::fake();
        $member = Member::factory()->create(['email' => 'old@example.com']);
        $this->assertNotNull($member->email_verified_at);

        $this->actingAs($member, 'member')->put('/user/profile-information', [
            'name' => $member->name,
            'email' => 'new@example.com',
            'locale' => 'en',
        ]);

        $member->refresh();
        $this->assertSame('new@example.com', $member->email);
        $this->assertNull($member->email_verified_at);
        Mail::assertQueued(VerifyMemberEmailMail::class);
    }

    public function test_member_can_update_their_password(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('old-password-123')]);

        $response = $this->actingAs($member, 'member')->put('/user/password', [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Hash::check('new-password-456', $member->fresh()->password));
    }

    public function test_updating_password_with_wrong_current_password_fails(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('old-password-123')]);

        $this->actingAs($member, 'member')->put('/user/password', [
            'current_password' => 'not-the-right-password',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $this->assertTrue(Hash::check('old-password-123', $member->fresh()->password));
    }

    public function test_member_can_delete_their_account_with_the_correct_password(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('correct-horse-battery-staple')]);

        $response = $this->actingAs($member, 'member')->delete('/account', [
            'password' => 'correct-horse-battery-staple',
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
        $this->assertGuest('member');
    }

    public function test_deleting_account_fails_with_the_wrong_password(): void
    {
        $member = Member::factory()->create(['password' => bcrypt('correct-horse-battery-staple')]);

        $response = $this->actingAs($member, 'member')->delete('/account', [
            'password' => 'not-it',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseHas('members', ['id' => $member->id]);
    }

    // --- Guard isolation from Filament's admin panel -----------------------

    public function test_a_logged_in_member_cannot_access_the_admin_panel(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')
            ->get('/admin')
            ->assertRedirect('/admin/login');
    }

    public function test_a_logged_in_admin_user_is_not_authenticated_as_a_member(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/account')
            ->assertRedirect('/login');
    }

    public function test_admin_panel_access_is_unaffected_by_the_member_guard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }
}
