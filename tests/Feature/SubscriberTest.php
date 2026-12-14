<?php

namespace Tests\Feature;

use App\Mail\SubscriberConfirmationMail;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SubscriberTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_creates_a_pending_subscriber_and_sends_a_confirmation_email(): void
    {
        Mail::fake();

        $response = $this->post('/subscribe', ['email' => 'jane@example.com', 'source' => 'footer']);

        $response->assertRedirect();
        $response->assertSessionHas('newsletter_sent', true);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'jane@example.com',
            'status' => 'pending',
            'source' => 'footer',
        ]);

        $subscriber = Subscriber::where('email', 'jane@example.com')->firstOrFail();
        $this->assertNotEmpty($subscriber->confirm_token);
        $this->assertNotEmpty($subscriber->unsubscribe_token);
        $this->assertNull($subscriber->confirmed_at);

        Mail::assertQueued(SubscriberConfirmationMail::class, function (SubscriberConfirmationMail $mail) use ($subscriber) {
            return $mail->hasTo($subscriber->email);
        });
    }

    public function test_signup_lowercases_the_email_and_normalises_an_unknown_source(): void
    {
        Mail::fake();

        $this->post('/subscribe', ['email' => 'Jane@Example.com', 'source' => 'totally-not-a-real-source']);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'jane@example.com',
            'source' => 'other',
        ]);
    }

    public function test_confirming_a_valid_token_marks_the_subscriber_confirmed_and_clears_the_token(): void
    {
        $subscriber = Subscriber::create(['email' => 'jane@example.com']);
        $token = $subscriber->confirm_token;

        $response = $this->get('/subscribe/confirm/'.$token);

        $response->assertOk();
        $response->assertSee(__('subscribe.confirm_success_title'));

        $subscriber->refresh();
        $this->assertSame('confirmed', $subscriber->status);
        $this->assertNotNull($subscriber->confirmed_at);
        $this->assertNull($subscriber->confirm_token);
    }

    public function test_confirming_an_invalid_token_shows_an_invalid_page_without_touching_any_subscriber(): void
    {
        Subscriber::create(['email' => 'jane@example.com']);

        $response = $this->get('/subscribe/confirm/'.str_repeat('x', 32));

        $response->assertOk();
        $this->assertDatabaseHas('subscribers', ['email' => 'jane@example.com', 'status' => 'pending']);
    }

    public function test_honeypot_submission_is_silently_dropped(): void
    {
        Mail::fake();

        $response = $this->post('/subscribe', [
            'email' => 'bot@example.com',
            'hp_website' => 'https://spambot.example.com',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('subscribers', 0);
        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    public function test_invalid_email_fails_validation_and_creates_no_subscriber(): void
    {
        $response = $this->post('/subscribe', ['email' => 'not-an-email']);

        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseCount('subscribers', 0);
    }

    public function test_repeated_submissions_are_rate_limited(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/subscribe', ['email' => "lead{$i}@example.com"]);
            $response->assertStatus(302);
        }

        $sixth = $this->post('/subscribe', ['email' => 'lead6@example.com']);
        $sixth->assertStatus(429);
    }

    public function test_unsubscribe_marks_a_confirmed_subscriber_unsubscribed(): void
    {
        $subscriber = Subscriber::create(['email' => 'jane@example.com']);
        $subscriber->markConfirmed();

        $response = $this->get('/subscribe/unsubscribe/'.$subscriber->unsubscribe_token);

        $response->assertOk();
        $this->assertSame('unsubscribed', $subscriber->fresh()->status);
    }

    public function test_unsubscribe_with_an_invalid_token_shows_an_invalid_page(): void
    {
        $response = $this->get('/subscribe/unsubscribe/'.str_repeat('x', 32));

        $response->assertOk();
    }

    public function test_resubscribing_after_unsubscribe_requires_a_fresh_confirmation_click(): void
    {
        Mail::fake();

        $subscriber = Subscriber::create(['email' => 'jane@example.com']);
        $subscriber->markConfirmed();
        $subscriber->markUnsubscribed();
        $oldConfirmToken = $subscriber->confirm_token;

        $this->post('/subscribe', ['email' => 'jane@example.com']);

        $subscriber->refresh();
        $this->assertSame('pending', $subscriber->status);
        $this->assertNull($subscriber->confirmed_at);
        $this->assertNotSame($oldConfirmToken, $subscriber->confirm_token);

        Mail::assertQueued(SubscriberConfirmationMail::class);
    }

    public function test_signing_up_again_while_pending_resends_the_confirmation_without_creating_a_duplicate_row(): void
    {
        Mail::fake();

        $this->post('/subscribe', ['email' => 'jane@example.com']);
        $this->post('/subscribe', ['email' => 'jane@example.com']);

        $this->assertDatabaseCount('subscribers', 1);
        Mail::assertQueued(SubscriberConfirmationMail::class, 2);
    }

    public function test_signing_up_again_while_already_confirmed_sends_no_further_email(): void
    {
        Mail::fake();

        $subscriber = Subscriber::create(['email' => 'jane@example.com']);
        $subscriber->markConfirmed();

        $response = $this->post('/subscribe', ['email' => 'jane@example.com']);

        // Same generic success response either way — this endpoint never
        // reveals whether an address is already subscribed.
        $response->assertRedirect();
        Mail::assertNothingQueued();
    }

    public function test_preferences_page_updates_the_locale(): void
    {
        $subscriber = Subscriber::create(['email' => 'jane@example.com', 'locale' => 'en']);
        $subscriber->markConfirmed();

        $response = $this->post('/subscribe/preferences/'.$subscriber->unsubscribe_token, ['locale' => 'fr']);

        $response->assertRedirect(route('subscribers.preferences', $subscriber->unsubscribe_token));
        $this->assertSame('fr', $subscriber->fresh()->locale);
        $this->assertSame('confirmed', $subscriber->fresh()->status);
    }

    public function test_preferences_page_can_unsubscribe(): void
    {
        $subscriber = Subscriber::create(['email' => 'jane@example.com']);
        $subscriber->markConfirmed();

        $this->post('/subscribe/preferences/'.$subscriber->unsubscribe_token, [
            'locale' => 'en',
            'action' => 'unsubscribe',
        ]);

        $this->assertSame('unsubscribed', $subscriber->fresh()->status);
    }

    public function test_preferences_page_with_invalid_token_is_not_found(): void
    {
        $this->get('/subscribe/preferences/'.str_repeat('x', 32))->assertNotFound();
    }

    public function test_guests_are_redirected_away_from_the_admin_subscribers_list(): void
    {
        $this->get('/admin/subscribers')->assertRedirect('/admin/login');
    }

    public function test_authenticated_user_can_view_the_admin_subscribers_list(): void
    {
        $user = User::factory()->create();
        Subscriber::create(['email' => 'jane@example.com']);

        $this->actingAs($user)
            ->get('/admin/subscribers')
            ->assertOk()
            ->assertSee('jane@example.com');
    }
}
