<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Models\Member;
use App\Models\Watchlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    use RefreshDatabase;

    private function coin(array $overrides = []): Cryptocurrency
    {
        static $n = 0;
        $n++;

        return Cryptocurrency::create(array_merge([
            'name' => "Coin {$n}",
            'symbol' => "c{$n}",
            'slug' => "coin-{$n}",
            'current_price' => 100,
            'market_cap_rank' => $n,
            'price_change_percentage_24h_in_currency' => 1.5,
        ], $overrides));
    }

    // --- Guest handling -------------------------------------------------------

    public function test_guest_sees_an_account_creation_prompt_not_a_bare_redirect(): void
    {
        $response = $this->get('/watchlist');

        $response->assertOk();
        $response->assertSee(__('watchlist.guest_title'));
        $response->assertSee(route('register'));
    }

    public function test_guest_cannot_add_to_a_watchlist(): void
    {
        $coin = $this->coin();

        // This app only renders JSON exceptions under /api/* (see
        // bootstrap/app.php shouldRenderJsonWhen) — /watchlist is outside
        // that, so an unauthenticated hit here redirects rather than 401s.
        // The real UI never triggers this path at all: <x-watchlist-star>
        // checks isAuthenticated server-side and sends guests straight to
        // /register without ever calling the endpoint (see app.js
        // watchlistStar). What actually matters here is that no row gets
        // created either way.
        $response = $this->postJson('/watchlist', ['crypto_id' => $coin->id]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('watchlists', 0);
    }

    // --- Empty / populated states ----------------------------------------------

    public function test_member_with_no_items_sees_the_empty_state(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member, 'member')
            ->get('/watchlist')
            ->assertOk()
            ->assertSee(__('watchlist.empty_title'));
    }

    public function test_member_watchlist_page_lists_their_coins_in_position_order(): void
    {
        $member = Member::factory()->create();
        $first = $this->coin(['name' => 'Alpha Coin']);
        $second = $this->coin(['name' => 'Beta Coin']);

        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $second->id, 'position' => 0]);
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $first->id, 'position' => 1]);

        $response = $this->actingAs($member, 'member')->get('/watchlist');

        $response->assertOk();
        $body = $response->getContent();
        // Beta (position 0) must appear before Alpha (position 1) in the HTML.
        $this->assertTrue(strpos($body, 'Beta Coin') < strpos($body, 'Alpha Coin'));
    }

    // --- Add / remove -----------------------------------------------------------

    public function test_member_can_add_a_coin_to_their_watchlist(): void
    {
        $member = Member::factory()->create();
        $coin = $this->coin();

        $response = $this->actingAs($member, 'member')->postJson('/watchlist', ['crypto_id' => $coin->id]);

        $response->assertCreated();
        $this->assertDatabaseHas('watchlists', ['member_id' => $member->id, 'crypto_id' => $coin->id]);
    }

    public function test_adding_the_same_coin_twice_does_not_duplicate_it(): void
    {
        $member = Member::factory()->create();
        $coin = $this->coin();

        $this->actingAs($member, 'member')->postJson('/watchlist', ['crypto_id' => $coin->id]);
        $response = $this->actingAs($member, 'member')->postJson('/watchlist', ['crypto_id' => $coin->id]);

        $response->assertOk();
        $this->assertSame(1, Watchlist::where('member_id', $member->id)->count());
    }

    public function test_member_can_remove_a_coin_from_their_watchlist(): void
    {
        $member = Member::factory()->create();
        $coin = $this->coin();
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $coin->id, 'position' => 0]);

        $response = $this->actingAs($member, 'member')->deleteJson("/watchlist/{$coin->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('watchlists', ['member_id' => $member->id, 'crypto_id' => $coin->id]);
    }

    public function test_member_cannot_remove_another_members_watchlist_item(): void
    {
        $owner = Member::factory()->create();
        $intruder = Member::factory()->create();
        $coin = $this->coin();
        Watchlist::create(['member_id' => $owner->id, 'crypto_id' => $coin->id, 'position' => 0]);

        $this->actingAs($intruder, 'member')->deleteJson("/watchlist/{$coin->id}")->assertOk();

        // The endpoint doesn't error (it's scoped, not a 403) — it just
        // can't touch a row that isn't the intruder's, so the owner's
        // entry must still be there.
        $this->assertDatabaseHas('watchlists', ['member_id' => $owner->id, 'crypto_id' => $coin->id]);
    }

    // --- Free-plan limit ----------------------------------------------------------

    public function test_free_plan_limit_is_enforced(): void
    {
        config(['watchlist.free_limit' => 2]);
        $member = Member::factory()->create();
        $coins = [$this->coin(), $this->coin(), $this->coin()];

        $this->actingAs($member, 'member')->postJson('/watchlist', ['crypto_id' => $coins[0]->id])->assertCreated();
        $this->actingAs($member, 'member')->postJson('/watchlist', ['crypto_id' => $coins[1]->id])->assertCreated();

        $response = $this->actingAs($member, 'member')->postJson('/watchlist', ['crypto_id' => $coins[2]->id]);

        $response->assertStatus(422);
        $this->assertSame(2, Watchlist::where('member_id', $member->id)->count());
    }

    // --- Reordering ---------------------------------------------------------------

    public function test_member_can_reorder_their_watchlist(): void
    {
        $member = Member::factory()->create();
        $a = $this->coin();
        $b = $this->coin();
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $a->id, 'position' => 0]);
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $b->id, 'position' => 1]);

        $response = $this->actingAs($member, 'member')->postJson('/watchlist/reorder', [
            'order' => [$b->id, $a->id],
        ]);

        $response->assertOk();
        $this->assertSame(0, Watchlist::where('member_id', $member->id)->where('crypto_id', $b->id)->value('position'));
        $this->assertSame(1, Watchlist::where('member_id', $member->id)->where('crypto_id', $a->id)->value('position'));
    }

    public function test_reorder_ignores_crypto_ids_belonging_to_another_member(): void
    {
        $member = Member::factory()->create();
        $other = Member::factory()->create();
        $mine = $this->coin();
        $theirs = $this->coin();
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $mine->id, 'position' => 0]);
        Watchlist::create(['member_id' => $other->id, 'crypto_id' => $theirs->id, 'position' => 0]);

        $this->actingAs($member, 'member')->postJson('/watchlist/reorder', [
            'order' => [$theirs->id, $mine->id],
        ])->assertOk();

        // Untouched — the intruder's payload just matched zero of their rows.
        $this->assertSame(0, Watchlist::where('member_id', $other->id)->where('crypto_id', $theirs->id)->value('position'));
    }

    // --- Star button on the market table / coin page ------------------------------

    public function test_market_table_marks_a_favorited_coin_for_the_current_member(): void
    {
        $member = Member::factory()->create();
        $favorited = $this->coin(['name' => 'Favorited Coin']);
        $notFavorited = $this->coin(['name' => 'Other Coin']);
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $favorited->id, 'position' => 0]);

        $response = $this->actingAs($member, 'member')->get('/?search=Coin');

        $response->assertOk();
        // Both rows render a watchlistStar component; only the favorited
        // one should be constructed with favorited=true.
        $response->assertSee("watchlistStar({$favorited->id}, true", false);
        $response->assertSee("watchlistStar({$notFavorited->id}, false", false);
    }

    public function test_market_table_search_page_does_not_run_a_query_per_row(): void
    {
        $member = Member::factory()->create();
        for ($i = 0; $i < 8; $i++) {
            $this->coin();
        }

        DB::enableQueryLog();
        $this->actingAs($member, 'member')->get('/?search=Coin')->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Generous upper bound, not an exact count — the point is that this
        // stays flat as the coin count grows, not proportional to it (a
        // real N+1 here would scale with the 8 rows above).
        $this->assertLessThan(15, $queryCount);
    }

    public function test_coin_detail_page_reflects_favorited_state(): void
    {
        $member = Member::factory()->create();
        $coin = $this->coin();
        Watchlist::create(['member_id' => $member->id, 'crypto_id' => $coin->id, 'position' => 0]);

        $response = $this->actingAs($member, 'member')->get("/currencies/{$coin->slug}");

        $response->assertOk();
        $response->assertSee("watchlistStar({$coin->id}, true", false);
    }
}
