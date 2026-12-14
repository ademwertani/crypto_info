<?php

namespace Tests\Feature;

use App\Services\GlobalMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Market cap, dominance and Fear & Greed: never invented, also when an API is down. */
class GlobalMarketServiceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $withMarketFigures = false;

    private function fakeApis(bool $working): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            'api.coingecko.com/*' => $working
                ? Http::response(['data' => ['total_market_cap' => ['usd' => 2.5e12], 'market_cap_percentage' => ['btc' => 55.123, 'eth' => 12.0]]])
                : Http::response('', 500),
            'api.alternative.me/*' => $working
                ? Http::response(['data' => [['value' => '71', 'value_classification' => 'Greed', 'timestamp' => '1786000000']]])
                : Http::response('<html>Error</html>'),
        ]);
    }

    private function stats(): array
    {
        return app(GlobalMarketService::class)->getGlobalStats();
    }

    public function test_reads_both_apis_once_and_keeps_the_figures(): void
    {
        $this->fakeApis(working: true);

        $this->assertSame(55.1, $this->stats()['btc_dominance']);
        $this->assertSame(71, $this->stats()['fng_value']);
        Http::assertSentCount(2);
    }

    public function test_the_last_known_figures_stay_for_a_day_when_the_apis_are_down(): void
    {
        $this->fakeApis(working: true);
        $this->stats();

        $this->travel(2)->hours();
        $this->fakeApis(working: false);
        $this->assertSame(55.1, $this->stats()['btc_dominance']);
        $this->assertSame(71, $this->stats()['fng_value']);

        $this->travel(2)->days();
        $this->assertSame(0.0, $this->stats()['btc_dominance']);
        $this->assertNull($this->stats()['fng_value']);
    }

    public function test_visitors_do_not_all_wait_for_an_api_that_is_down(): void
    {
        $this->fakeApis(working: false);

        $this->stats();
        $this->stats();
        Http::assertSentCount(2);

        $this->travel(61)->seconds();
        $this->fakeApis(working: true);
        $this->assertSame(71, $this->stats()['fng_value']);
    }

    /** These pages used to show made-up figures (50, "Neutral", 52%) in that case. */
    #[DataProvider('pagesWithMarketFigures')]
    public function test_pages_work_without_any_figure(string $path): void
    {
        $this->fakeApis(working: false);

        $this->get($path)->assertOk();
    }

    /** @return array<int, array{string}> */
    public static function pagesWithMarketFigures(): array
    {
        return [['/'], ['/fear-and-greed-index'], ['/bitcoin-dominance'], ['/crypto-market-cap'], ['/gainers'], ['/losers'], ['/trending'], ['/compare']];
    }
}
