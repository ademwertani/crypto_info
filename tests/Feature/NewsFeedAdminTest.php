<?php

namespace Tests\Feature;

use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The `news` table (fed every 30 min by app:fetch-news, CryptoPanic RSS)
 * previously had no admin page at all — this covers the read-only
 * NewsResource added to give it real dashboard visibility.
 */
class NewsFeedAdminTest extends TestCase
{
    use RefreshDatabase;

    private function newsItem(array $overrides = []): News
    {
        static $n = 0;
        $n++;

        return News::create(array_merge([
            'title' => "Market update #{$n}",
            'slug' => "market-update-{$n}",
            'summary' => 'Summary text.',
            'url' => "https://example.com/news-{$n}",
            'source' => 'CryptoPanic',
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

    public function test_resource_is_registered_in_its_own_data_feeds_group_distinct_from_news_posts(): void
    {
        $this->assertSame('Data Feeds', NewsResource::getNavigationGroup());
        $this->assertTrue(NewsResource::shouldRegisterNavigation());
    }
}
