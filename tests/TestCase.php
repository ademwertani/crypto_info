<?php

namespace Tests;

use App\Http\Controllers\SitemapController;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

abstract class TestCase extends BaseTestCase
{
    /**
     * Every public page shows the market ticker. With these figures already
     * cached, page tests don't depend on CoinGecko and Alternative.me being
     * reachable. Set to false where the figures themselves are the subject.
     */
    protected bool $withMarketFigures = true;

    /**
     * The cached sitemap.xml is a real file on disk, shared across every
     * test run regardless of which (isolated, per-test) database is
     * active — a stale copy left over from an earlier test (or a manual
     * request during local dev) can make an unrelated test see content
     * that doesn't match its own DB state. Confirmed cause of a real false
     * failure during development; start every test with a clean slate.
     */
    protected function setUp(): void
    {
        parent::setUp();

        @unlink(SitemapController::cachePath());

        // A test that forgets to fake an API fails instead of calling it.
        Http::preventStrayRequests();

        // Waiting for a quota or between two attempts takes no time here.
        Sleep::fake();

        if ($this->withMarketFigures) {
            Cache::put('market_figures', [
                'total_market_cap' => 2.0e12, 'total_volume_24h' => 9.0e10, 'btc_dominance' => 55.0, 'eth_dominance' => 12.0,
                'active_cryptocurrencies' => 17000, 'markets' => 1200, 'market_cap_change_24h' => -1.5,
            ], 900);
            Cache::put('market_sentiment', [
                'fng_value' => 30, 'fng_classification' => 'Fear', 'fng_timestamp' => now()->timestamp, 'fng_updated_at' => now()->toDateTimeString(),
            ], 900);
        }
    }
}
