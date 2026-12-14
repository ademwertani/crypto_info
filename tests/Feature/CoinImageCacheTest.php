<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Services\CoinImageCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoinImageCacheTest extends TestCase
{
    use RefreshDatabase;

    // A real, minimal 1x1 PNG — GD needs valid image bytes to convert.
    private function onePixelPng(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    }

    private function makeCoin(array $overrides = []): Cryptocurrency
    {
        return Cryptocurrency::create(array_merge([
            'name' => 'Bitcoin',
            'symbol' => 'BTC',
            'slug' => 'bitcoin',
            'image_url' => 'https://coin-images.coingecko.com/coins/images/1/large/bitcoin.png?1696501400',
        ], $overrides));
    }

    private function fakePublicDisk(): void
    {
        Storage::fake('public');
        Cache::forget(CoinImageCacheService::WARMED_SET_CACHE_KEY);
    }

    public function test_local_url_is_null_until_the_image_is_warmed(): void
    {
        $this->fakePublicDisk();
        $coin = $this->makeCoin();

        $this->assertNull(app(CoinImageCacheService::class)->localUrlFor($coin));
    }

    public function test_warm_fetches_the_small_variant_converts_to_webp_and_caches_it_on_the_public_disk(): void
    {
        $this->fakePublicDisk();
        Http::fake(['coin-images.coingecko.com/*' => Http::response($this->onePixelPng(), 200)]);

        $coin = $this->makeCoin();
        $service = app(CoinImageCacheService::class);

        $ok = $service->warm($coin);

        $this->assertTrue($ok);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/small/'));

        Storage::disk('public')->assertExists('coin-images/bitcoin-'.substr(md5($coin->image_url), 0, 10).'.webp');
    }

    public function test_warm_is_idempotent_and_does_not_refetch_an_already_cached_image(): void
    {
        $this->fakePublicDisk();
        Http::fake(['coin-images.coingecko.com/*' => Http::response($this->onePixelPng(), 200)]);

        $coin = $this->makeCoin();
        $service = app(CoinImageCacheService::class);

        $this->assertTrue($service->warm($coin));
        $this->assertTrue($service->warm($coin));

        Http::assertSentCount(1);
    }

    public function test_warm_returns_false_without_throwing_when_the_fetch_fails(): void
    {
        $this->fakePublicDisk();
        Http::fake(['coin-images.coingecko.com/*' => Http::response('', 500)]);

        $coin = $this->makeCoin();

        $this->assertFalse(app(CoinImageCacheService::class)->warm($coin));
        $this->assertNull(app(CoinImageCacheService::class)->localUrlFor($coin));
    }

    public function test_local_url_resolves_once_warmed_and_the_cache_key_is_cleared(): void
    {
        $this->fakePublicDisk();
        Http::fake(['coin-images.coingecko.com/*' => Http::response($this->onePixelPng(), 200)]);

        $coin = $this->makeCoin();
        $service = app(CoinImageCacheService::class);
        $service->warm($coin);

        // The warmed-filename set is cached for 5 min (see
        // CoinImageCacheService::warmedFilenames()) — warming a new image
        // must invalidate it so it's visible without waiting out the TTL,
        // same as WarmCoinImageCache::handle() does after a real run.
        Cache::forget(CoinImageCacheService::WARMED_SET_CACHE_KEY);

        $url = $service->localUrlFor($coin);
        $this->assertNotNull($url);
        $this->assertStringContainsString('coin-images/bitcoin-', $url);
        $this->assertStringEndsWith('.webp', $url);
    }

    public function test_display_image_url_falls_back_to_the_remote_url_when_not_warmed(): void
    {
        $this->fakePublicDisk();
        $coin = $this->makeCoin();

        $this->assertSame($coin->image_url, $coin->displayImageUrl());
    }
}
