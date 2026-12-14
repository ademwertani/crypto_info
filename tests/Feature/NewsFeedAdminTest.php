<?php

namespace Tests\Feature;

use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakesGroq;
use Tests\Support\FakesNewsFeeds;
use Tests\TestCase;

/**
 * The `news` table (fed every 30 min by app:fetch-news from the publishers'
 * RSS feeds): what came in, what became of it, and the buttons to act on it.
 */
class NewsFeedAdminTest extends TestCase
{
    use FakesGroq, FakesNewsFeeds, RefreshDatabase;

    private function newsItem(array $overrides = []): News
    {
        static $n = 0;
        $n++;

        return News::create(array_merge([
            'title' => "Market update #{$n}",
            'slug' => "market-update-{$n}",
            'summary' => 'Summary text.',
            'url' => "https://example.com/news-{$n}",
            'source' => 'CoinDesk',
            'sentiment' => 'neutral',
            'published_at' => now(),
        ], $overrides));
    }

    public function test_guests_are_redirected_away_from_the_admin_panel(): void
    {
        $this->get('/admin/news-feed')->assertRedirect('/admin/login');
    }

    public function test_authenticated_user_can_view_the_news_feed_list(): void
    {
        $user = User::factory()->create();
        $this->newsItem(['title' => 'Bitcoin breaks new ground']);

        $this->actingAs($user)
            ->get('/admin/news-feed')
            ->assertOk()
            ->assertSee('Bitcoin breaks new ground');
    }

    public function test_view_action_shows_the_item_without_allowing_edits(): void
    {
        $user = User::factory()->create();
        $item = $this->newsItem(['title' => 'Ethereum upgrade announced']);

        Livewire::actingAs($user)
            ->test(ListNews::class)
            ->callTableAction('view', $item)
            ->assertSuccessful();

        $this->assertSame('Ethereum upgrade announced', $item->fresh()->title);
    }

    public function test_admin_can_delete_a_stray_item(): void
    {
        $user = User::factory()->create();
        $item = $this->newsItem();

        Livewire::actingAs($user)
            ->test(ListNews::class)
            ->callTableAction('delete', $item);

        $this->assertModelMissing($item);
    }

    public function test_sentiment_filter_narrows_the_list(): void
    {
        $user = User::factory()->create();
        $positive = $this->newsItem(['sentiment' => 'positive']);
        $negative = $this->newsItem(['sentiment' => 'negative']);

        Livewire::actingAs($user)
            ->test(ListNews::class)
            ->filterTable('sentiment', 'positive')
            ->assertCanSeeTableRecords([$positive])
            ->assertCanNotSeeTableRecords([$negative]);
    }

    /** @return array<string, mixed> */
    private function draft(): array
    {
        return [
            'meta_title' => 'Example Exchange Volume',
            'content_html' => '<p>Example Exchange said trading volume reached a new high this week, according to a company statement.</p>'.
                '<p>The record in trading volume was reported by CoinDesk, which based its story on the statement of the company.</p>',
            'category' => 'market',
            'key_takeaways' => [],
        ];
    }

    private function writableItem(): News
    {
        return $this->newsItem([
            'title' => 'Example Exchange Reports Record Trading Volume',
            'summary' => 'Example Exchange said trading volume reached a new high this week, according to a company statement.',
        ]);
    }

    public function test_an_article_can_be_written_from_an_item(): void
    {
        $item = $this->writableItem();
        $this->fakeGroq([$this->draft()]);

        Livewire::actingAs(User::factory()->create())
            ->test(ListNews::class)
            ->callTableAction('write', $item)
            ->assertNotified('Published')
            ->assertTableActionHidden('write', $item);

        $this->assertSame('published', $item->fresh()->post->status);
        $this->get('/news/'.$item->fresh()->post->slug)->assertOk();
    }

    public function test_an_article_with_open_remarks_becomes_a_draft_without_a_rewrite(): void
    {
        $item = $this->writableItem();
        $this->fakeGroq([$this->draft()], [$this->rejectingReview()]);

        Livewire::actingAs(User::factory()->create())
            ->test(ListNews::class)
            ->callTableAction('write', $item)
            ->assertNotified('Draft ready for review');

        $this->assertSame('draft', $item->fresh()->post->status);
        $this->assertWrittenTimes(1); // someone is waiting in front of the screen
    }

    public function test_a_groq_error_is_shown_and_the_item_can_be_tried_again(): void
    {
        $item = $this->writableItem();
        $this->fakeGroq([Http::response(['error' => ['message' => 'The model does not exist', 'code' => 'model_not_found']], 404)]);

        Livewire::actingAs(User::factory()->create())
            ->test(ListNews::class)
            ->callTableAction('write', $item)
            ->assertNotified('No article was written');

        $this->assertSame(News::STATUS_PENDING, $item->fresh()->status);
        $this->assertSame(0, $item->fresh()->attempts);
        $this->assertDatabaseCount('news_posts', 0);
    }

    public function test_the_feeds_can_be_fetched_by_hand(): void
    {
        $this->fakeFeeds([['title' => 'Fresh story', 'link' => 'https://www.coindesk.com/fresh']]);

        Livewire::actingAs(User::factory()->create())
            ->test(ListNews::class)
            ->callAction('fetchFeeds')
            ->assertNotified('1 new items imported');

        $this->assertDatabaseHas('news', ['title' => 'Fresh story']);
    }

    public function test_hiding_an_item_takes_it_off_the_site_for_good(): void
    {
        $item = $this->newsItem(['title' => 'Unwanted story', 'url' => 'https://www.coindesk.com/unwanted']);
        $this->get('/news')->assertSee('Unwanted story');

        $page = Livewire::actingAs(User::factory()->create())->test(ListNews::class)->callTableAction('hide', $item);

        $this->get('/news')->assertDontSee('Unwanted story');

        // The next import doesn't bring it back, unlike a deleted one.
        $this->fakeFeeds([['title' => 'Unwanted story', 'link' => 'https://www.coindesk.com/unwanted']]);
        $this->artisan('app:fetch-news')->assertSuccessful();
        $this->assertSame(News::STATUS_HIDDEN, $item->fresh()->status);

        $page->callTableAction('unhide', $item);
        $this->get('/news')->assertSee('Unwanted story');
    }

    public function test_the_list_shows_and_filters_by_what_became_of_each_item(): void
    {
        $post = NewsPost::create(['title' => 'Post', 'content' => '<p>Text.</p>', 'status' => 'draft']);
        $written = $this->newsItem(['status' => News::STATUS_PROCESSED, 'news_post_id' => $post->id]);
        $failed = $this->newsItem(['status' => News::STATUS_FAILED, 'status_reason' => 'Groq response was not valid JSON']);

        Livewire::actingAs(User::factory()->create())
            ->test(ListNews::class)
            ->assertSee('Groq response was not valid JSON')
            ->filterTable('status', [News::STATUS_FAILED])
            ->assertCanSeeTableRecords([$failed])
            ->assertCanNotSeeTableRecords([$written]);
    }

    public function test_resource_is_registered_in_its_own_data_feeds_group_distinct_from_news_posts(): void
    {
        $this->assertSame('Data Feeds', NewsResource::getNavigationGroup());
        $this->assertTrue(NewsResource::shouldRegisterNavigation());
    }
}
