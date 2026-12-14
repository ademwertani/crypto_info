<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Imported RSS items on the public pages: before this they were only visible in /admin. */
class NewsHeadlinesTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $overrides */
    private function headline(string $title, array $overrides = []): News
    {
        return News::create([
            'title' => $title, 'slug' => str($title)->slug(), 'summary' => 'Summary text.',
            'url' => 'https://www.coindesk.com/'.str($title)->slug(), 'source' => 'CoinDesk', 'published_at' => now()->subMinutes(5),
            ...$overrides,
        ]);
    }

    public function test_imported_items_appear_on_the_news_page_and_link_to_the_publisher(): void
    {
        $this->headline('Fresh from the feed');

        $this->get('/news')
            ->assertOk()
            ->assertSee('Fresh from the feed')
            ->assertSee('CoinDesk')
            ->assertSee('href="https://www.coindesk.com/fresh-from-the-feed"', false);
    }

    public function test_hidden_and_old_items_do_not_appear(): void
    {
        $this->headline('Hidden by an admin', ['status' => News::STATUS_HIDDEN]);
        $this->headline('Two weeks old', ['published_at' => now()->subDays(14)]);

        $this->get('/news')->assertOk()->assertDontSee('Hidden by an admin')->assertDontSee('Two weeks old');
    }

    public function test_an_item_leaves_the_headlines_when_its_article_is_published(): void
    {
        $post = NewsPost::create(['title' => 'Our article', 'content' => '<p>Text.</p>', 'status' => 'draft', 'published_at' => now()->subMinute()]);
        $this->headline('Their headline', ['status' => News::STATUS_PROCESSED, 'news_post_id' => $post->id]);

        // Waiting for review: the story itself isn't hidden from readers.
        $this->get('/news')->assertSee('Their headline')->assertDontSee('Our article');

        $post->update(['status' => 'published']);

        $this->get('/news')->assertSee('Our article')->assertDontSee('Their headline');
    }

    public function test_the_search_also_covers_the_headlines(): void
    {
        $this->headline('Solana network upgrade');
        $this->headline('Ethereum staking record');

        $this->get('/news?search=solana')->assertSee('Solana network upgrade')->assertDontSee('Ethereum staking record');
    }

    public function test_the_today_page_only_shows_headlines_of_today(): void
    {
        $this->travelTo(now()->setTime(15, 0));
        $this->headline('Published this morning', ['published_at' => now()->setTime(9, 0)]);
        $this->headline('Published yesterday', ['published_at' => now()->subDay()]);

        $this->get('/news/today')->assertOk()->assertSee('Published this morning')->assertDontSee('Published yesterday');
    }

    public function test_a_title_with_html_is_shown_as_text(): void
    {
        $this->headline('<script>alert(1)</script> news', ['slug' => 'script-news']);

        $this->get('/news')->assertDontSee('<script>alert(1)</script>', false);
    }
}
