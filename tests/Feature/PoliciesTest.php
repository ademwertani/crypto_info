<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Models\Member;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * These exercise the Policy classes directly through Gate::forUser()/->can()
 * — not through the controllers — because WatchlistController and
 * AccountController already scope every query to the acting user, so the
 * "deny" branch of each policy is structurally unreachable from an HTTP
 * request. This is what actually proves the auto-discovered policies (see
 * App\Models\X -> App\Policies\XPolicy, no explicit registration in this
 * app) are wired correctly and discriminate owner/self vs. everyone else.
 */
class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    // --- WatchlistPolicy --------------------------------------------------

    public function test_watchlist_policy_allows_the_owner_to_update_their_item(): void
    {
        $owner = Member::factory()->create();
        $coin = Cryptocurrency::create([
            'name' => 'Bitcoin', 'symbol' => 'btc', 'slug' => 'bitcoin', 'market_cap_rank' => 1,
        ]);
        $item = Watchlist::create(['member_id' => $owner->id, 'crypto_id' => $coin->id, 'position' => 0]);

        $this->assertTrue($owner->can('update', $item));
        $this->assertTrue($owner->can('delete', $item));
    }

    public function test_watchlist_policy_denies_a_non_owner(): void
    {
        $owner = Member::factory()->create();
        $intruder = Member::factory()->create();
        $coin = Cryptocurrency::create([
            'name' => 'Bitcoin', 'symbol' => 'btc', 'slug' => 'bitcoin', 'market_cap_rank' => 1,
        ]);
        $item = Watchlist::create(['member_id' => $owner->id, 'crypto_id' => $coin->id, 'position' => 0]);

        $this->assertFalse($intruder->can('update', $item));
        $this->assertFalse($intruder->can('delete', $item));
    }

    public function test_watchlist_policy_allows_any_member_to_create(): void
    {
        $member = Member::factory()->create();

        $this->assertTrue($member->can('create', Watchlist::class));
    }

    // --- MemberPolicy -------------------------------------------------------

    public function test_member_policy_allows_a_member_to_view_update_and_delete_themselves(): void
    {
        $member = Member::factory()->create();

        $this->assertTrue($member->can('view', $member));
        $this->assertTrue($member->can('update', $member));
        $this->assertTrue($member->can('delete', $member));
    }

    public function test_member_policy_denies_access_to_another_members_account(): void
    {
        $member = Member::factory()->create();
        $other = Member::factory()->create();

        $this->assertFalse($member->can('view', $other));
        $this->assertFalse($member->can('update', $other));
        $this->assertFalse($member->can('delete', $other));
    }

    // --- SubscriberPolicy -----------------------------------------------------

    public function test_subscriber_policy_lets_any_admin_view_and_delete(): void
    {
        $admin = User::factory()->create();
        $subscriber = Subscriber::create(['email' => 'jane@example.com', 'status' => 'confirmed']);

        $this->assertTrue($admin->can('viewAny', Subscriber::class));
        $this->assertTrue($admin->can('view', $subscriber));
        $this->assertTrue($admin->can('delete', $subscriber));
        $this->assertTrue($admin->can('deleteAny', Subscriber::class));
    }

    public function test_subscriber_policy_forbids_create_and_update_even_for_an_admin(): void
    {
        // Subscribers only ever originate from the public double opt-in
        // form (see SubscriberResource, which has no create/edit pages) —
        // the policy documents that on purpose.
        $admin = User::factory()->create();
        $subscriber = Subscriber::create(['email' => 'jane@example.com', 'status' => 'confirmed']);

        $this->assertFalse($admin->can('create', Subscriber::class));
        $this->assertFalse($admin->can('update', $subscriber));
    }

    // --- Auto-discovery sanity check ------------------------------------------

    public function test_policies_are_auto_discovered_without_explicit_registration(): void
    {
        $member = Member::factory()->create();
        $coin = Cryptocurrency::create([
            'name' => 'Ethereum', 'symbol' => 'eth', 'slug' => 'ethereum', 'market_cap_rank' => 2,
        ]);
        $item = Watchlist::create(['member_id' => $member->id, 'crypto_id' => $coin->id, 'position' => 0]);

        $this->assertInstanceOf(
            \App\Policies\WatchlistPolicy::class,
            Gate::getPolicyFor(Watchlist::class)
        );
        $this->assertTrue(Gate::forUser($member)->allows('update', $item));
    }
}
