<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Models\NewsPost;
use App\Services\HomeMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The homepage, and the figures it works out from the tracked coins. */
class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
        Cache::put('market_figures', [
            'total_market_cap' => 2.5e12, 'total_volume_24h' => 8.1e10, 'market_cap_change_24h' => -3.65,
            'btc_dominance' => 55.1, 'eth_dominance' => 12.0, 'active_cryptocurrencies' => 20806, 'markets' => 1000,
        ]);
        Cache::put('market_sentiment', ['fng_value' => 20, 'fng_classification' => 'Extreme Fear', 'fng_timestamp' => null, 'fng_updated_at' => null]);
    }

    /** @param array<string, mixed> $values */
    private function coin(string $slug, int $rank, ?float $change, array $values = []): Cryptocurrency
    {
        return Cryptocurrency::create([
            'name' => ucfirst($slug), 'symbol' => substr($slug, 0, 3), 'slug' => $slug, 'market_cap_rank' => $rank,
            'current_price' => 10, 'market_cap' => 1e9, 'total_volume' => 1e6,
            'price_change_percentage_24h_in_currency' => $change,
            ...$values,
        ]);
    }

    private function seedCoins(): void
    {
        $this->coin('bitcoin', 1, 1.0, ['current_price' => 50000, 'market_cap' => 1e12, 'total_volume' => 4e10, 'ath' => 100000]);
        $this->coin('ethereum', 2, 2.5, ['current_price' => 1399.2, 'market_cap' => 2e11, 'total_volume' => 1e10]);
        $this->coin('steady', 3, 0.001, ['total_volume' => 5e10]);
        $this->coin('faller', 4, -12.345);
        $this->coin('riser', 5, 30.0);
        $this->coin('slipping', 6, -0.5);
        $this->coin('unknown', 7, null);
        $this->coin('gone', 8, 99.0, ['is_active' => false]);
        foreach (range(9, 13) as $rank) {
            $this->coin("filler{$rank}", $rank, 0.0);
        }
    }

    private function home(string $url = '/'): TestResponse
    {
        return $this->get($url)->assertOk();
    }

    public function test_only_the_coins_of_the_latest_sync_count(): void
    {
        $this->seedCoins();
        $market = app(HomeMarketService::class);

        $this->assertCount(12, $market->coins());
        $this->assertSame(12, HomeMarketService::trackedCount());
        $this->assertSame(['up' => 3, 'down' => 2, 'flat' => 6], $market->breadth());
    }

    public function test_movers_are_sorted_and_never_mix_up_gains_and_losses(): void
    {
        $this->seedCoins();
        $market = app(HomeMarketService::class);

        $this->assertSame(['riser', 'ethereum', 'bitcoin', 'steady'], $market->gainers()->pluck('slug')->all());
        $this->assertSame(['faller', 'slipping'], $market->losers()->pluck('slug')->all());
        $this->assertSame(['steady', 'bitcoin', 'ethereum'], $market->mostTraded()->take(3)->pluck('slug')->all());
    }

    public function test_insights_are_worked_out_from_the_tracked_coins(): void
    {
        $this->seedCoins();
        $market = app(HomeMarketService::class);

        $this->assertSame(2, $market->aheadOfBitcoin());
        // Ten largest: 1.2 trillion + 8 coins of one billion, out of 10 such coins.
        $this->assertEqualsWithDelta((1.2e12 + 8e9) / (1.2e12 + 1e10) * 100, $market->topTenShare(), 0.001);

        $this->home()->assertSee('−50.0%')->assertSee('$100,000')->assertSee('2 of 12');
    }

    public function test_the_homepage_states_how_many_coins_it_tracks_not_how_many_exist(): void
    {
        $this->seedCoins();

        $this->home()
            ->assertSee(__('home.intro', ['count' => 12]))
            ->assertSee(__('home.tracked', ['count' => 12]))
            ->assertDontSee('20,806')
            ->assertDontSee('20806');

        $this->get('/about')->assertOk()->assertDontSee('20,806');
    }

    public function test_figures_come_from_the_database_and_the_market_services(): void
    {
        $this->seedCoins();

        $this->home()
            ->assertSee('$50,000.00')
            ->assertSee('$1,399.20')
            ->assertSee('$2.50T')
            ->assertSee('$81.00B')
            ->assertSee('55.1%')
            ->assertSee(__('fng.extreme_fear'))
            ->assertSee(__('home.pulse_up', ['count' => 3]))
            ->assertDontSee('/currencies/gone', false);
    }

    public function test_nothing_is_invented_while_the_database_is_empty(): void
    {
        $this->home()
            ->assertSee(__('home.headline'))
            ->assertSee(__('market.no_results'))
            ->assertDontSee(__('home.movers_title'))
            ->assertDontSee(__('home.insights_title'))
            ->assertDontSee(__('home.pulse_title'))
            ->assertDontSee('$0.00');
    }

    public function test_unavailable_global_figures_are_left_out(): void
    {
        $this->seedCoins();
        Cache::forget('market_figures');
        Cache::forget('market_sentiment');

        $this->home()
            ->assertSee('$50,000.00')
            ->assertDontSee(__('home.dominance').':')
            ->assertDontSee(__('fng.extreme_fear'));
    }

    public function test_search_results_and_next_pages_have_the_table_without_the_hero(): void
    {
        foreach (range(1, 55) as $rank) {
            $this->coin("coin{$rank}", $rank, 1.0);
        }

        $this->home('/?search=coin7')->assertSee(__('home.results_for', ['query' => 'coin7']))->assertSee('/currencies/coin7', false)->assertDontSee(__('home.headline'));
        $this->home('/?page=2')->assertSee('/currencies/coin55', false)->assertDontSee(__('home.headline'));
        $this->home('/?search=nothing')->assertSee(__('home.search_empty'));
        $this->home('/?search='.urlencode('<script>alert(1)</script>'))->assertDontSee('<script>alert(1)', false);
    }

    public function test_every_page_has_one_main_heading(): void
    {
        $this->seedCoins();

        foreach (['/', '/?search=bitcoin', '/?page=2'] as $url) {
            $this->assertSame(1, substr_count($this->home($url)->getContent(), '<h1'), $url);
        }
    }

    public function test_the_news_title_says_whether_it_is_from_today(): void
    {
        $this->seedCoins();
        $post = fn (string $title, $date): NewsPost => NewsPost::create(['title' => $title, 'content' => 'Text', 'category' => 'market', 'status' => 'published', 'published_at' => $date]);

        $post('An older story', now()->subDays(3));
        $this->home()->assertSee('An older story')->assertSee(__('home.latest_news'))->assertDontSee('>'.e(__('home.today_news')).'<', false);

        $this->travelTo(now()->startOfDay()->addHours(12));
        $post('A fresh story', now()->subHour());
        Cache::forget('home_today_news');
        Cache::forget('home_latest_news');
        $this->home()->assertSee('A fresh story')->assertSee('>'.e(__('home.today_news')).'<', false);
    }

    public function test_the_homepage_is_translated(): void
    {
        $this->seedCoins();

        foreach (['en', 'fr', 'ar', 'es', 'de', 'pt'] as $locale) {
            $this->get("/lang/{$locale}");
            $page = $this->home()
                ->assertSee(__('home.headline', [], $locale))
                ->assertSee(__('home.movers_title', [], $locale))
                ->assertSee(__('home.partner_links', [], $locale));

            $this->assertDoesNotMatchRegularExpression('/>\s*(home|common|pagination|fng|nav|table)\.[a-z_]+\s*</', $page->getContent(), $locale);
        }
    }

    public function test_amounts_and_changes_are_written_the_same_way_everywhere(): void
    {
        $this->blade('<x-money :value="1690000000000" />')->assertSee('$1.69T');
        $this->blade('<x-money :value="894230000000" short />')->assertSee('$894B');
        $this->blade('<x-money :value="740640" />')->assertSee('$740.64K');
        $this->blade('<x-money :value="null" />')->assertSee('—');

        $this->blade('<x-change :value="1.234" />')->assertSee('tone-up')->assertSee('1.23%');
        $this->blade('<x-change :value="-0.5" />')->assertSee('tone-down')->assertSee('0.50%');
        $this->blade('<x-change :value="0.001" />')->assertSee('tone-neutral')->assertSee('0.00%');
        $this->blade('<x-change :value="null" />')->assertSee('—')->assertDontSee('%');

        $this->blade('<x-sparkline :prices="[1, 2, 3]" />')->assertSee('text-up')->assertSee('<svg', false);
        $this->blade('<x-sparkline :prices="[]" />')->assertDontSee('<svg', false);
    }
}
