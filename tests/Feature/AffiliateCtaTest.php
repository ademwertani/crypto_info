<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Models\Platform;
use App\Services\AffiliateExchangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AffiliateCtaTest extends TestCase
{
    use RefreshDatabase;

    private function makeExchange(array $overrides = []): Platform
    {
        static $n = 0;
        $n++;

        return Platform::create(array_merge([
            'slug' => "exchange-{$n}",
            'name' => "Exchange {$n}",
            'type' => 'exchange',
            'best_for' => 'Testing',
            'pros' => ['Fast'],
            'cons' => ['None'],
            'status' => 'published',
            'affiliate_url' => "https://exchange-{$n}.example/ref=CRYPTOINFO",
            'coin_cta_priority' => $n,
        ], $overrides));
    }

    public function test_coin_page_renders_the_cta_for_both_variants_with_coin_page_placement(): void
    {
        $this->makeExchange();
        $coin = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);

        $response = $this->get('/currencies/'.$coin->slug);

        $response->assertOk();
        $response->assertSee('Want to buy Bitcoin?');
        $response->assertSee('data-affiliate-placement="coin_page"', false);
        // Rendered for both the sidebar and mobile variants.
        $response->assertSee('data-affiliate-coin="bitcoin"', false);
    }

    public function test_cta_is_entirely_absent_when_no_partner_exchange_lists_the_coin(): void
    {
        $this->makeExchange(['excluded_coin_slugs' => ['obscure-coin']]);
        $coin = Cryptocurrency::create(['name' => 'Obscure Coin', 'symbol' => 'OBS', 'slug' => 'obscure-coin']);

        $response = $this->get('/currencies/'.$coin->slug);

        $response->assertOk();
        $response->assertDontSee('data-affiliate-placement="coin_page"', false);
        $response->assertDontSee('Want to buy');
    }

    public function test_draft_and_wallet_platforms_are_never_featured(): void
    {
        $this->makeExchange(['status' => 'draft']);
        $this->makeExchange(['type' => 'wallet']);
        $coin = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);

        $exchanges = app(AffiliateExchangeService::class)->topExchangesFor($coin);

        $this->assertTrue($exchanges->isEmpty());
    }

    public function test_platform_without_a_cta_priority_is_never_featured(): void
    {
        $this->makeExchange(['coin_cta_priority' => null]);
        $coin = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);

        $exchanges = app(AffiliateExchangeService::class)->topExchangesFor($coin);

        $this->assertTrue($exchanges->isEmpty());
    }

    public function test_max_coin_rank_excludes_low_ranked_coins(): void
    {
        $this->makeExchange(['max_coin_rank' => 10]);
        $lowRanked = Cryptocurrency::create(['name' => 'Niche Coin', 'symbol' => 'NCH', 'slug' => 'niche-coin', 'market_cap_rank' => 20]);
        $highRanked = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin', 'market_cap_rank' => 1]);

        $service = app(AffiliateExchangeService::class);

        $this->assertTrue($service->topExchangesFor($lowRanked)->isEmpty());
        $this->assertCount(1, $service->topExchangesFor($highRanked));
    }

    public function test_exchanges_are_ordered_by_priority_and_capped_at_the_configured_limit(): void
    {
        config(['affiliate_cta.limit' => 3]);

        $this->makeExchange(['name' => 'Third', 'coin_cta_priority' => 3]);
        $this->makeExchange(['name' => 'First', 'coin_cta_priority' => 1]);
        $this->makeExchange(['name' => 'Second', 'coin_cta_priority' => 2]);
        $this->makeExchange(['name' => 'Fourth (over the limit)', 'coin_cta_priority' => 4]);

        $coin = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);

        $exchanges = app(AffiliateExchangeService::class)->topExchangesFor($coin);

        $this->assertSame(['First', 'Second', 'Third'], $exchanges->pluck('name')->all());
    }

    public function test_promoting_a_platform_invalidates_the_cached_exchange_list(): void
    {
        $exchange = $this->makeExchange(['coin_cta_priority' => 1]);
        $coin = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);

        $service = app(AffiliateExchangeService::class);
        $this->assertCount(1, $service->topExchangesFor($coin));

        $exchange->update(['coin_cta_priority' => null]);

        $this->assertTrue($service->topExchangesFor($coin)->isEmpty());
    }
}
