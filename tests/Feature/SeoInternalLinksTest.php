<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Cryptocurrency;
use App\Models\MoneyPage;
use App\Models\NewsPost;
use App\Services\InternalLinkAuditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoInternalLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cluster_with_a_pillar_and_satellites_has_no_orphans(): void
    {
        MoneyPage::create([
            'type' => 'best_list', 'cluster' => 'exchanges', 'is_pillar' => true,
            'h1' => 'Best Exchanges', 'slug' => 'best-exchanges',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        MoneyPage::create([
            'type' => 'exchange_review', 'cluster' => 'exchanges',
            'h1' => 'Binance Review', 'slug' => 'binance-review',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->artisan('seo:internal-links')
            ->expectsOutputToContain('No orphan pages.')
            ->assertSuccessful();
    }

    public function test_a_money_page_with_no_cluster_siblings_is_reported_as_an_orphan(): void
    {
        MoneyPage::create([
            'type' => 'how_to', 'cluster' => 'standalone-cluster',
            'h1' => 'Lonely Guide', 'slug' => 'lonely-guide',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->artisan('seo:internal-links')
            ->expectsOutputToContain('Lonely Guide')
            ->assertSuccessful();
    }

    public function test_crypto_page_linked_from_a_buy_asset_guide_is_not_an_orphan(): void
    {
        $bitcoin = Cryptocurrency::create(['name' => 'Bitcoin', 'symbol' => 'BTC', 'slug' => 'bitcoin']);

        MoneyPage::create([
            'type' => 'buy_asset', 'cluster' => 'exchanges',
            'h1' => 'How to Buy Bitcoin', 'slug' => 'how-to-buy-bitcoin',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
            'related_coin_ids' => [$bitcoin->id],
        ]);

        $result = app(InternalLinkAuditor::class)->run();

        $node = $result['nodes']->firstWhere('key', 'crypto:bitcoin');
        $this->assertNotNull($node);
        $this->assertGreaterThan(0, $node['incoming']);
    }

    public function test_a_truly_unlinked_article_is_flagged_as_an_orphan(): void
    {
        Article::create([
            'title' => 'Untouched Article',
            'slug' => 'untouched-article',
            'sections' => ['<p>Body</p>'],
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->artisan('seo:internal-links')
            ->expectsOutputToContain('Untouched Article')
            ->assertSuccessful();
    }

    public function test_crypto_pages_link_to_each_other_by_market_cap_proximity_with_no_guides_or_articles_at_all(): void
    {
        foreach (range(1, 5) as $rank) {
            Cryptocurrency::create(['name' => "Coin {$rank}", 'symbol' => "C{$rank}", 'slug' => "coin-{$rank}", 'market_cap_rank' => $rank]);
        }

        $result = app(InternalLinkAuditor::class)->run();

        $cryptoOrphans = $result['orphans']->where('type', 'crypto');
        $this->assertCount(0, $cryptoOrphans, 'every crypto page should receive a link from a rank neighbor');
    }

    public function test_an_uncategorized_article_is_not_an_orphan_once_other_articles_exist(): void
    {
        Article::create([
            'title' => 'Has A Category', 'slug' => 'has-a-category',
            'sections' => ['<p>Body</p>'], 'status' => 'published', 'published_at' => now()->subDay(),
        ]);
        Article::create([
            'title' => 'No Category At All', 'slug' => 'no-category-at-all',
            'sections' => ['<p>Body</p>'], 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $result = app(InternalLinkAuditor::class)->run();

        $node = $result['nodes']->firstWhere('key', 'blog:no-category-at-all');
        $this->assertGreaterThan(0, $node['incoming'], 'the categorized article should pad its related list with the uncategorized one');
    }

    public function test_news_posts_cross_link_via_recent_news_and_are_not_orphans(): void
    {
        NewsPost::create([
            'title' => 'News One', 'slug' => 'news-one', 'content' => '<p>Body</p>',
            'status' => 'published', 'published_at' => now()->subDay(),
        ]);
        NewsPost::create([
            'title' => 'News Two', 'slug' => 'news-two', 'content' => '<p>Body</p>',
            'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $result = app(InternalLinkAuditor::class)->run();

        $this->assertCount(0, $result['orphans']->where('type', 'news_post'));
    }
}
