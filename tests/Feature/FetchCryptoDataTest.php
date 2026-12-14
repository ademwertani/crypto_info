<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Services\IntegrationMonitor;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** app:fetch-crypto-data, the price sync that runs every ten minutes. */
class FetchCryptoDataTest extends TestCase
{
    use RefreshDatabase;

    protected bool $withMarketFigures = false;

    /** @param array<string, mixed> $overrides */
    private function coin(string $id, int $rank, array $overrides = []): array
    {
        return [
            'id' => $id, 'symbol' => substr($id, 0, 4), 'name' => ucfirst($id), 'image' => "https://coin-images.coingecko.com/{$id}.png",
            'current_price' => 100.5, 'market_cap' => 1e12 / $rank, 'market_cap_rank' => $rank, 'total_volume' => 1e9,
            'price_change_percentage_1h_in_currency' => 0.1, 'price_change_percentage_24h_in_currency' => 2.5, 'price_change_percentage_7d_in_currency' => -3.2,
            'ath' => 200, 'ath_date' => '2024-03-14T07:10:36.635Z', 'sparkline_in_7d' => ['price' => [1, 2.5, 3]],
            ...$overrides,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function coins(int $count): array
    {
        return array_map(fn (int $rank): array => $this->coin("coin-{$rank}", $rank), range(1, $count));
    }

    private function fakeCoinGecko(mixed $markets, mixed $global = null): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/coins/markets*' => is_array($markets) ? Http::response($markets) : $markets,
            'api.coingecko.com/api/v3/global' => $global ?? Http::response(['data' => [
                'total_market_cap' => ['usd' => 2.5e12], 'total_volume' => ['usd' => 9e10], 'market_cap_percentage' => ['btc' => 55.123, 'eth' => 12.0],
                'active_cryptocurrencies' => 17000, 'markets' => 1200, 'market_cap_change_percentage_24h_usd' => -1.234,
            ]]),
            'api.alternative.me/*' => Http::response(['data' => [['value' => '30', 'value_classification' => 'Fear', 'timestamp' => '1786000000']]]),
        ]);
    }

    public function test_saves_the_coins_and_the_market_figures(): void
    {
        $this->fakeCoinGecko([$this->coin('bitcoin', 1), $this->coin('ethereum', 2)]);

        $this->artisan('app:fetch-crypto-data')->expectsOutputToContain('Updated 2 coins.')->assertSuccessful();

        $bitcoin = Cryptocurrency::firstWhere('slug', 'bitcoin');
        $this->assertSame('BITC', $bitcoin->symbol);
        $this->assertEquals(100.5, $bitcoin->current_price);
        $this->assertTrue($bitcoin->is_active);
        $this->assertEquals(2.5e12, Cache::get('market_figures')['total_market_cap']);
        $this->assertSame(30, Cache::get('market_sentiment')['fng_value']);

        // The pages read the stored figures: no further API call.
        Http::assertSentCount(3);
        $this->get('/crypto-market-cap')->assertOk();
        $this->get('/fear-and-greed-index')->assertOk();
        Http::assertSentCount(3);
    }

    public function test_updating_a_coin_keeps_its_creation_date(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->fakeCoinGecko([$this->coin('bitcoin', 1)]);
        $this->artisan('app:fetch-crypto-data');

        $this->travelTo('2026-06-01 12:00:00');
        $this->artisan('app:fetch-crypto-data');

        $coin = Cryptocurrency::sole();
        $this->assertSame('2026-01-01', $coin->created_at->toDateString());
        $this->assertSame('2026-06-01', $coin->updated_at->toDateString());
    }

    public function test_coins_that_left_the_top_250_disappear_from_the_lists_but_keep_their_page(): void
    {
        $gone = Cryptocurrency::create(['name' => 'Formerly Big', 'symbol' => 'OLD', 'slug' => 'formerly-big', 'market_cap_rank' => 3, 'current_price' => 1]);
        $this->fakeCoinGecko($this->coins(250));

        $this->artisan('app:fetch-crypto-data')->expectsOutputToContain('1 left the top 250.')->assertSuccessful();

        $this->assertFalse($gone->fresh()->is_active);
        $this->get('/')->assertOk()->assertDontSee('Formerly Big');
        $this->get('/currencies/formerly-big')->assertOk()->assertSee('Formerly Big');
    }

    public function test_an_incomplete_answer_removes_nothing_from_the_lists(): void
    {
        Cryptocurrency::create(['name' => 'Still Big', 'symbol' => 'BIG', 'slug' => 'still-big', 'market_cap_rank' => 3, 'current_price' => 1]);
        $this->fakeCoinGecko($this->coins(40));

        $this->artisan('app:fetch-crypto-data')->assertSuccessful();

        $this->assertTrue(Cryptocurrency::firstWhere('slug', 'still-big')->is_active);
    }

    public function test_a_coin_that_returns_to_the_top_250_is_listed_again(): void
    {
        Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin', 'is_active' => false]);
        $this->fakeCoinGecko([$this->coin('bitcoin', 1)]);

        $this->artisan('app:fetch-crypto-data')->assertSuccessful();

        $this->assertTrue(Cryptocurrency::sole()->is_active);
    }

    public function test_unusable_values_do_not_cost_the_other_coins(): void
    {
        $this->fakeCoinGecko([
            $this->coin('bitcoin', 1),
            $this->coin('strange', 2, ['image' => 'missing_large.png', 'current_price' => null, 'ath_date' => 'not a date', 'sparkline_in_7d' => null]),
            ['id' => null, 'name' => 'No id'],
            'not even a coin',
        ]);

        $this->artisan('app:fetch-crypto-data')->expectsOutputToContain('2 could not be read or saved')->assertSuccessful();

        $strange = Cryptocurrency::firstWhere('slug', 'strange');
        $this->assertNull($strange->image_url);
        $this->assertNull($strange->current_price);
        $this->assertNull($strange->ath_date);
    }

    public function test_when_coingecko_is_down_the_previous_prices_stay(): void
    {
        Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin', 'market_cap_rank' => 1, 'current_price' => 48000]);
        $this->fakeCoinGecko(Http::response('', 503), Http::response('', 503));

        $this->artisan('app:fetch-crypto-data')->assertFailed();

        $this->assertEquals(48000, Cryptocurrency::sole()->current_price);
        $this->assertTrue(Cryptocurrency::sole()->is_active);
        $this->assertStringContainsString('The site keeps showing the previous ones.', ScheduledTaskMonitor::statuses()['app:fetch-crypto-data']['message']);
        $this->assertFalse(IntegrationMonitor::statuses()['coingecko']['ok']);
    }

    public function test_a_rate_limit_is_waited_out(): void
    {
        $this->fakeCoinGecko(Http::sequence()
            ->push(['status' => ['error_message' => 'Too many requests']], 429, ['Retry-After' => '20'])
            ->push([$this->coin('bitcoin', 1)]));

        $this->artisan('app:fetch-crypto-data')->assertSuccessful();

        $this->assertDatabaseCount('cryptocurrencies', 1);
    }

    public function test_the_api_key_is_only_sent_when_there_is_one(): void
    {
        $this->fakeCoinGecko([$this->coin('bitcoin', 1)]);

        $this->artisan('app:fetch-crypto-data');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'markets') && ! $request->hasHeader('x-cg-demo-api-key'));

        config(['services.coingecko.api_key' => 'demo-key']);
        $this->artisan('app:fetch-crypto-data');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'markets') && $request->hasHeader('x-cg-demo-api-key', 'demo-key'));
    }
}
