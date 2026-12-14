<?php

namespace Tests\Feature;

use App\Models\News;
use App\Services\IntegrationMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesNewsFeeds;
use Tests\TestCase;

/** app:fetch-news: what gets into the `news` table, and what a broken feed does. */
class NewsImportTest extends TestCase
{
    use FakesNewsFeeds, RefreshDatabase;

    public function test_imports_the_items_of_every_feed(): void
    {
        $this->fakeFeeds(
            [['title' => 'A CoinDesk story', 'link' => 'https://www.coindesk.com/a', 'description' => '<p>Text with <b>HTML</b> &amp; entities.</p>']],
            [['title' => 'A CoinTelegraph story', 'link' => 'https://cointelegraph.com/b']],
        );

        $this->artisan('app:fetch-news')->expectsOutputToContain('Imported 2 new items')->assertSuccessful();

        $item = News::firstWhere('source', 'CoinDesk');
        $this->assertSame('Text with HTML & entities.', $item->summary);
        $this->assertSame(News::STATUS_PENDING, $item->status);
        $this->assertSame(1, News::where('source', 'CoinTelegraph')->count());
    }

    public function test_running_again_imports_nothing_twice(): void
    {
        $this->fakeFeeds([['title' => 'A story', 'link' => 'https://www.coindesk.com/a']]);

        $this->artisan('app:fetch-news')->assertSuccessful();
        $this->artisan('app:fetch-news')->expectsOutputToContain('Imported 0 new items, 1 already known')->assertSuccessful();

        $this->assertDatabaseCount('news', 1);
    }

    public function test_the_same_story_is_recognised_under_another_link_or_headline(): void
    {
        $this->fakeFeeds([
            ['title' => 'A story', 'link' => 'https://www.coindesk.com/a?utm_source=rss'],
            ['title' => 'A story, updated headline', 'link' => 'https://www.coindesk.com/a/?utm_source=other&utm_medium=feed'],
            ['title' => 'A story', 'link' => 'https://www.coindesk.com/republished'],
            ['title' => 'Another story', 'link' => 'https://www.coindesk.com/a?page=2'],
        ]);

        $this->artisan('app:fetch-news')->assertSuccessful();

        $this->assertSame(['A story', 'Another story'], News::orderBy('id')->pluck('title')->all());
    }

    /** Links over 255 characters used to stop the whole import: 292 runs failed on the live site. */
    public function test_a_very_long_link_is_imported_with_the_rest(): void
    {
        $long = 'https://www.coindesk.com/'.str_repeat('very-long-path-', 30);
        $this->fakeFeeds([
            ['title' => 'Long link', 'link' => $long],
            ['title' => 'Normal link', 'link' => 'https://www.coindesk.com/normal'],
        ]);

        $this->artisan('app:fetch-news')->assertSuccessful();

        $this->assertDatabaseCount('news', 2);
        $this->assertSame($long, News::firstWhere('title', 'Long link')->url);
    }

    public function test_one_feed_being_down_does_not_hide_the_other(): void
    {
        Http::fake([
            'coindesk.com/*' => Http::response('', 503),
            'cointelegraph.com/*' => Http::response($this->rss([['title' => 'Still here', 'link' => 'https://cointelegraph.com/b']])),
        ]);

        $this->artisan('app:fetch-news')->expectsOutputToContain('The CoinDesk feed answered 503.')->assertSuccessful();

        $this->assertDatabaseHas('news', ['title' => 'Still here']);
        $this->assertFalse(IntegrationMonitor::statuses()['coindesk']['ok']);
        $this->assertTrue(IntegrationMonitor::statuses()['cointelegraph']['ok']);
    }

    public function test_the_command_fails_when_no_feed_answers(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->artisan('app:fetch-news')->assertFailed();
    }

    public function test_a_web_page_in_place_of_the_feed_counts_as_a_failure(): void
    {
        Http::fake(['*' => Http::response('<!DOCTYPE html><html><body>Please enable JavaScript</body></html>')]);

        $this->artisan('app:fetch-news')->expectsOutputToContain("The CoinDesk feed didn't return RSS.")->assertFailed();
    }

    public function test_a_feed_that_asks_for_fewer_requests_is_left_alone(): void
    {
        Http::fake([
            'coindesk.com/*' => Http::response('', 429, ['Retry-After' => '3600']),
            'cointelegraph.com/*' => Http::response($this->rss([])),
        ]);

        $this->artisan('app:fetch-news')->assertSuccessful();
        $this->artisan('app:fetch-news')->assertSuccessful();

        $this->assertCount(1, Http::recorded(fn ($request) => str_contains($request->url(), 'coindesk.com')));

        $this->travel(61)->minutes();
        $this->artisan('app:fetch-news')->assertSuccessful();
        $this->assertCount(2, Http::recorded(fn ($request) => str_contains($request->url(), 'coindesk.com')));
    }

    public function test_only_web_links_are_accepted_and_dates_are_never_in_the_future(): void
    {
        $this->fakeFeeds([
            ['title' => 'Script link', 'link' => 'javascript:alert(1)'],
            ['title' => 'Ahead of time', 'link' => 'https://www.coindesk.com/ahead', 'pubDate' => now()->addHours(5)->toRfc2822String()],
        ]);

        $this->artisan('app:fetch-news')->assertSuccessful();

        $this->assertSame('Ahead of time', News::sole()->title);
        $this->assertTrue(News::sole()->published_at->lessThanOrEqualTo(now()));
    }
}
