<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CryptoRelatedCoinsTest extends TestCase
{
    use RefreshDatabase;

    public function test_coin_page_links_to_its_closest_neighbors_by_market_cap_rank(): void
    {
        Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin', 'market_cap_rank' => 1]);
        Cryptocurrency::create(['name' => 'Ethereum', 'symbol' => 'ETH', 'slug' => 'ethereum', 'market_cap_rank' => 2]);
        Cryptocurrency::create(['name' => 'Tether', 'symbol' => 'USDT', 'slug' => 'tether', 'market_cap_rank' => 3]);
        // Enough filler coins that bitcoin's 6 nearest neighbors (ranks
        // 2-7) genuinely fill up before reaching the "far away" one —
        // otherwise, with too few coins in the fixture, limit(6) would
        // include it anyway for lack of closer candidates.
        foreach (range(4, 7) as $rank) {
            Cryptocurrency::create(['name' => "Filler {$rank}", 'symbol' => "F{$rank}", 'slug' => "filler-{$rank}", 'market_cap_rank' => $rank]);
        }
        $farAway = Cryptocurrency::create(['name' => 'Obscure Coin', 'symbol' => 'OBS', 'slug' => 'obscure-coin', 'market_cap_rank' => 500]);

        $response = $this->get('/currencies/bitcoin');

        $response->assertOk();
        $response->assertSee('Similar Market Cap');
        $response->assertSee(route('crypto.show', 'ethereum'), false);
        $response->assertSee(route('crypto.show', 'tether'), false);
        $response->assertDontSee(route('crypto.show', $farAway->slug), false);
    }

    public function test_coin_without_a_market_cap_rank_shows_no_related_section(): void
    {
        Cryptocurrency::create(['name' => 'Rankless Coin', 'symbol' => 'RLC', 'slug' => 'rankless-coin', 'market_cap_rank' => null]);

        $response = $this->get('/currencies/rankless-coin');

        $response->assertOk();
        $response->assertDontSee('Similar Market Cap');
    }
}
