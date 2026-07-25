<?php

namespace Tests\Feature;

use App\Http\Controllers\SitemapController;
use App\Models\MoneyPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapCacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_a_draft_guide_invalidates_the_cached_sitemap_immediately(): void
    {
        $page = MoneyPage::create([
            'type' => 'how_to', 'cluster' => 'exchanges',
            'h1' => 'Draft Guide', 'slug' => 'draft-guide-sitemap-test',
            'body_html' => '<p>Body</p>', 'status' => 'draft',
        ]);

        $this->get('/sitemap.xml')->assertOk();
        $this->assertFileExists(SitemapController::cachePath());

        $page->update(['status' => 'published', 'published_at' => now()->subMinute()]);

        $this->assertFileDoesNotExist(SitemapController::cachePath(), 'publishing should bust the cache, not wait out the 12h TTL');

        $this->get('/sitemap.xml')->assertSee(route('guides.show', $page->slug), false);
    }

    public function test_deleting_a_published_guide_invalidates_the_cached_sitemap(): void
    {
        $page = MoneyPage::create([
            'type' => 'how_to', 'cluster' => 'exchanges',
            'h1' => 'To Be Deleted', 'slug' => 'to-be-deleted-sitemap-test',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->get('/sitemap.xml')->assertSee(route('guides.show', $page->slug), false);

        $page->delete();

        $this->assertFileDoesNotExist(SitemapController::cachePath());
        $this->get('/sitemap.xml')->assertDontSee(route('guides.show', $page->slug), false);
    }

    public function test_incrementing_views_does_not_invalidate_the_sitemap_cache(): void
    {
        $page = MoneyPage::create([
            'type' => 'how_to', 'cluster' => 'exchanges',
            'h1' => 'Popular Guide', 'slug' => 'popular-guide-sitemap-test',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->get('/sitemap.xml')->assertOk();
        $this->assertFileExists(SitemapController::cachePath());

        $page->increment('views');

        // Would be gone if the views-only save had (wrongly) invalidated
        // the cache — see the wasChanged() guard in MoneyPage::booted().
        $this->assertFileExists(SitemapController::cachePath());
    }
}
