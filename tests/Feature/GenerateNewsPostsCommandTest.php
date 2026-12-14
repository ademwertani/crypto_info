<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesGroq;
use Tests\Support\FakesNewsFeeds;
use Tests\TestCase;

class GenerateNewsPostsCommandTest extends TestCase
{
    use FakesGroq, FakesNewsFeeds, RefreshDatabase;

    private const TITLE = 'Example Exchange Reports Record Trading Volume';

    /** @param array<string, mixed> $overrides */
    private function draft(array $overrides = []): array
    {
        return [
            'meta_title' => 'Example Exchange Hits Record Volume',
            'content_html' => '<p>Example Exchange said trading volume reached a new high this week, according to a company statement.</p>'.
                '<p>The record in trading volume was reported by CoinDesk, which based its story on the statement of the company.</p>',
            'category' => 'market',
            'key_takeaways' => ['Trading volume at Example Exchange reached a new high this week.'],
            ...$overrides,
        ];
    }

    private function fakeExampleFeed(): void
    {
        $this->fakeFeeds([[
            'title' => self::TITLE,
            'link' => 'https://example.com/news/record-volume',
            'pubDate' => 'Wed, 22 Jul 2026 08:00:00 +0000',
            'description' => 'Example Exchange said trading volume reached a new high this week, according to a company statement.',
        ]]);
    }

    public function test_dry_run_creates_nothing_and_calls_no_groq_api(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate', ['--dry-run' => true])->assertSuccessful();

        $this->assertDatabaseCount('news_posts', 0);
        $this->assertDatabaseCount('news', 0);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.groq.com'));
    }

    public function test_generates_and_publishes_immediately_when_every_check_passes(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $this->assertDatabaseCount('news_posts', 1);

        $post = NewsPost::first();
        $this->assertSame(self::TITLE, $post->title);
        $this->assertSame('published', $post->status);
        $this->assertSame(NewsPost::QUALITY_PASSED, $post->quality_status);
        $this->assertNull($post->quality_issues);
        $this->assertSame('https://example.com/news/record-volume', $post->source_url);
        $this->assertSame('CoinDesk', $post->source_name);
        $this->assertNotEmpty($post->content);
        $this->assertSame('2026-07-22', $post->published_at->format('Y-m-d'));

        $item = News::sole();
        $this->assertSame(News::STATUS_PROCESSED, $item->status);
        $this->assertTrue($item->post->is($post));

        // No manual "publish" step in the dashboard — it's live right away.
        $this->get('/news/'.$post->slug)->assertOk()->assertSee($post->title);
        $this->get('/news')->assertSee($post->title);
    }

    public function test_a_post_the_fact_checker_rejects_twice_stays_a_draft(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft()], [$this->rejectingReview('The source names no reason.')]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $post = NewsPost::sole();
        $this->assertSame('draft', $post->status);
        $this->assertSame(NewsPost::QUALITY_NEEDS_REVIEW, $post->quality_status);
        $this->assertStringContainsString('The source names no reason.', $post->quality_issues[0]);

        $this->assertWrittenTimes(2); // the post and one rewrite, no more
        $this->get('/news/'.$post->slug)->assertNotFound();
    }

    public function test_a_rejected_post_is_published_once_its_rewrite_passes(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq(
            [$this->draft(['meta_title' => 'First version']), $this->draft(['meta_title' => 'Example Exchange Record'])],
            [$this->rejectingReview(), $this->approvingReview()],
        );

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $post = NewsPost::sole();
        $this->assertSame('published', $post->status);
        $this->assertSame('Example Exchange Record', $post->meta_title);

        // The writer is told what was wrong with the first version.
        Http::assertSent(fn ($request) => str_contains($request->url(), 'groq')
            && ! $this->isReview($request)
            && str_contains($request['messages'][1]['content'], 'The source does not say so.'));
    }

    public function test_an_invented_figure_is_caught_even_when_the_fact_checker_approves(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft(['key_takeaways' => ['Trading volume rose 340% this week.']])]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $post = NewsPost::sole();
        $this->assertSame('draft', $post->status);
        $this->assertSame(['Figure not in the source: “340%”.'], $post->quality_issues);
    }

    public function test_nothing_is_published_automatically_when_auto_publish_is_off(): void
    {
        config(['news.auto_publish' => false]);
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $this->assertSame('draft', NewsPost::sole()->status);
        $this->assertSame(1, NewsPost::awaitingReview()->count());
    }

    public function test_rerun_is_idempotent_and_skips_already_published_articles(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();
        $this->assertDatabaseCount('news_posts', 1);
        Http::assertSentCount(4); // 2 RSS feeds + written + checked

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();
        $this->assertDatabaseCount('news_posts', 1);
        Http::assertSentCount(6); // + 2 more RSS re-fetches, no new Groq call
    }

    public function test_an_article_that_already_exists_for_the_same_link_is_not_written_again(): void
    {
        $existing = NewsPost::create([
            'title' => 'Our own headline', 'content' => '<p>Text.</p>', 'status' => 'published', 'published_at' => now(),
            'source_url' => 'https://example.com/news/record-volume',
        ]);
        $this->fakeFeeds([['title' => self::TITLE, 'link' => 'https://example.com/news/record-volume/?utm_source=rss&utm_medium=feed']]);
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate')->assertSuccessful();

        $this->assertDatabaseCount('news_posts', 1);
        $this->assertTrue(News::sole()->post->is($existing));
        $this->assertWrittenTimes(0);
    }

    public function test_the_same_event_from_a_second_publisher_is_not_published_twice(): void
    {
        NewsPost::create([
            'title' => 'Example Exchange posts record weekly volume', 'content' => '<p>Text.</p>', 'status' => 'published',
            'published_at' => '2026-07-22 06:00:00', 'source_url' => 'https://other.example/volume',
        ]);
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft()], [['same_event_as' => 1] + $this->approvingReview()]);

        $this->artisan('news:generate')->assertSuccessful();

        $this->assertDatabaseCount('news_posts', 1);
        $item = News::sole();
        $this->assertSame(News::STATUS_SKIPPED, $item->status);
        $this->assertStringContainsString('Example Exchange posts record weekly volume', $item->status_reason);
    }

    public function test_round_ups_and_price_predictions_are_not_rewritten(): void
    {
        $this->fakeFeeds([
            ['title' => 'Here’s what happened in crypto today', 'link' => 'https://example.com/a'],
            ['title' => 'Bitcoin price prediction: what is next', 'link' => 'https://example.com/b'],
        ]);
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate')->assertSuccessful();

        $this->assertSame(2, News::where('status', News::STATUS_SKIPPED)->count());
        $this->assertWrittenTimes(0);
        $this->get('/news')->assertSee('Here’s what happened in crypto today');
    }

    public function test_items_that_waited_too_long_are_not_published_late(): void
    {
        $old = News::create([
            'title' => 'Last week’s story', 'slug' => 'last-weeks-story', 'summary' => str_repeat('Long enough. ', 5),
            'url' => 'https://example.com/old', 'source' => 'CoinDesk', 'published_at' => now()->subDays(3),
        ]);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->fakeFeeds([]);
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate')->assertSuccessful();

        $this->assertSame(News::STATUS_SKIPPED, $old->fresh()->status);
        $this->assertWrittenTimes(0);
    }

    public function test_when_groq_is_down_the_run_fails_and_the_items_wait_for_the_next_one(): void
    {
        $this->fakeFeeds([
            ['title' => 'First story of the day', 'link' => 'https://example.com/1'],
            ['title' => 'Second story of the day', 'link' => 'https://example.com/2'],
        ]);
        $this->fakeGroq([Http::response(['error' => ['message' => 'Service unavailable']], 503)]);

        $this->artisan('news:generate')->expectsOutputToContain('Stopped: Groq answered 503')->assertFailed();

        $this->assertDatabaseCount('news_posts', 0);
        $this->assertSame(2, News::where('status', News::STATUS_PENDING)->where('attempts', 0)->count());
        $this->assertWrittenTimes(4); // one item, with its retries
    }

    /** What happened on 16 August 2026: every run "succeeded" without writing anything. */
    public function test_a_retired_model_stops_the_run_and_names_the_setting_to_change(): void
    {
        config(['services.groq.model' => 'old-model']);
        $this->fakeExampleFeed();
        $this->fakeGroq([Http::response(['error' => ['message' => 'The model `old-model` has been decommissioned', 'code' => 'model_decommissioned']], 400)]);

        $this->artisan('news:generate')
            ->expectsOutputToContain('Set GROQ_MODEL to a current model (now "old-model")')
            ->assertFailed();

        $this->assertWrittenTimes(1);
        $this->assertSame(News::STATUS_PENDING, News::sole()->status);
    }

    public function test_an_item_is_given_up_after_three_unusable_answers(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([Http::response($this->groqAnswer('not valid json {'))]);

        foreach ([1, 2, 3] as $attempt) {
            $this->artisan('news:generate')->assertFailed();
            $this->assertSame($attempt, News::sole()->attempts);
        }

        $this->assertSame(News::STATUS_FAILED, News::sole()->status);

        $this->artisan('news:generate')->assertSuccessful();
        $this->assertWrittenTimes(3);
    }

    public function test_missing_api_key_fails_fast_without_fetching_rss(): void
    {
        config(['services.groq.api_key' => null]);
        Http::fake();

        $this->artisan('news:generate', ['--limit' => 1])->assertFailed();

        $this->assertDatabaseCount('news_posts', 0);
        Http::assertNothingSent();
    }

    /**
     * Regression test for a real production incident: Groq returned a
     * 235-char meta_description for a Tesla/CoinDesk story, and MySQL
     * (varchar(255), strict mode) rejected the whole insert with
     * "Data too long for column 'meta_description'", crashing the batch.
     */
    public function test_oversized_texts_are_shortened_instead_of_crashing(): void
    {
        $this->fakeExampleFeed();
        $this->fakeGroq([$this->draft([
            'meta_title' => str_repeat('Oversized title ', 20),
            'meta_description' => str_repeat('This description is way too long. ', 10),
            'content_html' => '<p>'.str_repeat('a sentence that never ends and ', 60).'stops here.</p>',
        ])]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $post = NewsPost::sole();
        // 191, not 255 — AppServiceProvider sets Builder::defaultStringLength(191).
        $this->assertLessThanOrEqual(191, mb_strlen($post->meta_description));
        $this->assertLessThanOrEqual(60, mb_strlen($post->meta_title));
        $this->assertLessThanOrEqual(300, mb_strlen($post->excerpt));
    }

    public function test_no_rss_items_returned_is_not_an_error(): void
    {
        $this->fakeFeeds([]);
        $this->fakeGroq([$this->draft()]);

        $this->artisan('news:generate', ['--limit' => 1])->assertSuccessful();

        $this->assertDatabaseCount('news_posts', 0);
    }
}
