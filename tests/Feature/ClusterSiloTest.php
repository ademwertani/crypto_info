<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Models\MoneyPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClusterSiloTest extends TestCase
{
    use RefreshDatabase;

    private function makePage(array $overrides = []): MoneyPage
    {
        static $n = 0;
        $n++;

        return MoneyPage::create(array_merge([
            'type' => 'how_to',
            'cluster' => 'exchanges',
            'h1' => "Guide {$n}",
            'slug' => "guide-{$n}",
            'body_html' => '<p>Body</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ], $overrides));
    }

    public function test_satellite_page_links_to_the_cluster_pillar_and_siblings(): void
    {
        $pillar = $this->makePage(['h1' => 'Best Exchanges', 'slug' => 'best-exchanges', 'is_pillar' => true]);
        $satellite = $this->makePage(['h1' => 'Binance Review', 'slug' => 'binance-review']);

        $response = $this->get('/guides/'.$satellite->slug);

        $response->assertOk();
        $response->assertSee(route('guides.show', $pillar->slug), false);
        $response->assertSee('Best Exchanges');
    }

    public function test_pillar_page_shows_a_hub_of_every_satellite_instead_of_linking_itself(): void
    {
        $pillar = $this->makePage(['h1' => 'Best Exchanges', 'slug' => 'best-exchanges', 'is_pillar' => true]);
        $a = $this->makePage(['h1' => 'Binance Review', 'slug' => 'binance-review']);
        $b = $this->makePage(['h1' => 'Coinbase Review', 'slug' => 'coinbase-review']);

        $response = $this->get('/guides/'.$pillar->slug);

        $response->assertOk();
        $response->assertSee(route('guides.show', $a->slug), false);
        $response->assertSee(route('guides.show', $b->slug), false);
        // No self-link card back to the pillar from its own hub grid (the
        // H1 itself legitimately renders the same title in a different tag).
        $response->assertDontSee('<p class="font-semibold text-white text-sm leading-snug">Best Exchanges</p>', false);
    }

    public function test_satellites_from_other_clusters_are_never_pulled_in(): void
    {
        $this->makePage(['h1' => 'Best Exchanges', 'slug' => 'best-exchanges', 'cluster' => 'exchanges', 'is_pillar' => true]);
        $satellite = $this->makePage(['h1' => 'Binance Review', 'slug' => 'binance-review', 'cluster' => 'exchanges']);
        $otherCluster = $this->makePage(['h1' => 'Ledger Review', 'slug' => 'ledger-review', 'cluster' => 'wallets']);

        $response = $this->get('/guides/'.$satellite->slug);

        $response->assertOk();
        $response->assertDontSee('Ledger Review');
        $this->assertNotNull($otherCluster);
    }

    public function test_promoting_a_new_pillar_demotes_the_previous_one_in_the_same_cluster_and_locale(): void
    {
        $first = $this->makePage(['h1' => 'Old Pillar', 'slug' => 'old-pillar', 'is_pillar' => true]);
        $second = $this->makePage(['h1' => 'New Pillar', 'slug' => 'new-pillar']);

        $second->update(['is_pillar' => true]);

        $this->assertTrue($second->fresh()->is_pillar);
        $this->assertFalse($first->fresh()->is_pillar);
    }

    public function test_pillar_in_a_different_locale_is_not_affected(): void
    {
        $en = $this->makePage(['h1' => 'EN Pillar', 'slug' => 'en-pillar', 'locale' => 'en', 'is_pillar' => true]);
        $fr = $this->makePage(['h1' => 'FR Pillar', 'slug' => 'fr-pillar', 'locale' => 'fr']);

        $fr->update(['is_pillar' => true]);

        $this->assertTrue($en->fresh()->is_pillar);
        $this->assertTrue($fr->fresh()->is_pillar);
    }

    public function test_related_coins_and_pairwise_comparisons_render_from_related_coin_ids(): void
    {
        $btc = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);
        $eth = Cryptocurrency::create(['name' => 'Ethereum', 'symbol' => 'ETH', 'slug' => 'ethereum']);

        $page = $this->makePage([
            'h1' => 'How to Buy Bitcoin',
            'slug' => 'how-to-buy-bitcoin',
            'related_coin_ids' => [$btc->id, $eth->id],
        ]);

        $response = $this->get('/guides/'.$page->slug);

        $response->assertOk();
        $response->assertSee(route('crypto.show', 'bitcoin'), false);
        $response->assertSee(route('crypto.compare', ['slugA' => 'bitcoin', 'slugB' => 'ethereum']), false);
    }

    public function test_editor_pinned_related_pages_show_even_from_a_different_cluster(): void
    {
        $exchangePage = $this->makePage(['h1' => 'How to Buy Bitcoin', 'slug' => 'how-to-buy-bitcoin', 'cluster' => 'exchanges']);
        $walletPage = $this->makePage(['h1' => 'Best Wallets 2026', 'slug' => 'best-wallets-2026', 'cluster' => 'wallets']);

        $exchangePage->update(['related_page_ids' => [$walletPage->id]]);

        $response = $this->get('/guides/'.$exchangePage->slug);

        $response->assertOk();
        $response->assertSee('Best Wallets 2026');
    }
}
