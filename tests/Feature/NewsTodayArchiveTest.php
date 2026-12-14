<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTodayArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_today_page_shows_only_todays_published_posts(): void
    {
        NewsPost::create([
            'title' => 'Published Today',
            'slug' => 'published-today',
            'content' => '<p>Body</p>',
            'category' => 'market',
            'status' => 'published',
            'published_at' => now(),
        ]);

        NewsPost::create([
            'title' => 'Published Yesterday',
            'slug' => 'published-yesterday',
            'content' => '<p>Body</p>',
            'category' => 'market',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/news/today');

        $response->assertOk();
        $response->assertSee('Published Today');
        $response->assertDontSee('Published Yesterday');
    }

    public function test_archive_excludes_todays_posts(): void
    {
        NewsPost::create([
            'title' => 'Published Today',
            'slug' => 'published-today',
            'content' => '<p>Body</p>',
            'category' => 'market',
            'status' => 'published',
            'published_at' => now(),
        ]);

        NewsPost::create([
            'title' => 'Published Last Week',
            'slug' => 'published-last-week',
            'content' => '<p>Body</p>',
            'category' => 'bitcoin',
            'status' => 'published',
            'published_at' => now()->subWeek(),
        ]);

        $response = $this->get('/news/archive');

        $response->assertOk();
        $response->assertSee('Published Last Week');
        $response->assertDontSee('Published Today');
    }

    public function test_archive_filters_by_category(): void
    {
        NewsPost::create([
            'title' => 'Bitcoin Story',
            'slug' => 'bitcoin-story',
            'content' => '<p>Body</p>',
            'category' => 'bitcoin',
            'status' => 'published',
            'published_at' => now()->subWeek(),
        ]);

        NewsPost::create([
            'title' => 'Ethereum Story',
            'slug' => 'ethereum-story',
            'content' => '<p>Body</p>',
            'category' => 'ethereum',
            'status' => 'published',
            'published_at' => now()->subWeek(),
        ]);

        $response = $this->get('/news/archive?category=bitcoin');

        $response->assertOk();
        $response->assertSee('Bitcoin Story');
        $response->assertDontSee('Ethereum Story');
    }

    public function test_today_and_archive_routes_take_priority_over_slug_wildcard(): void
    {
        // Regression guard: /news/today and /news/archive must resolve to
        // their own controller actions, never attempt route-model-binding
        // a NewsPost with slug "today"/"archive" (see routes/web.php).
        $this->get('/news/today')->assertOk();
        $this->get('/news/archive')->assertOk();
    }
}
