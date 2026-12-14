<?php

namespace Tests\Feature;

use App\Filament\Resources\NewsPosts\NewsPostResource;
use App\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use App\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use App\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsPostAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_away_from_the_admin_panel(): void
    {
        $this->get('/admin/news-posts')->assertRedirect('/admin/login');
    }

    public function test_authenticated_user_can_view_the_news_posts_list(): void
    {
        $user = User::factory()->create();

        NewsPost::create([
            'title'   => 'Admin List Example',
            'slug'    => 'admin-list-example',
            'content' => '<p>Body</p>',
            'status'  => 'draft',
        ]);

        $this->actingAs($user)
            ->get('/admin/news-posts')
            ->assertOk()
            ->assertSee('Admin List Example');
    }

    public function test_creating_a_published_post_without_touching_the_date_still_shows_it_on_the_site(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateNewsPost::class)
            ->fillForm([
                'title' => 'Bitcoin Breaks New Ground',
                'status' => 'published',
                'content' => '<p>Body</p>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = NewsPost::where('title', 'Bitcoin Breaks New Ground')->firstOrFail();

        $this->assertNotNull($post->published_at);
        $this->assertTrue($post->published_at->lessThanOrEqualTo(now()));

        $this->get('/news')->assertSee('Bitcoin Breaks New Ground');
    }

    public function test_editing_a_post_updates_it_on_the_site(): void
    {
        $user = User::factory()->create();
        $post = NewsPost::create([
            'title'        => 'Original Title',
            'slug'         => 'original-title',
            'content'      => '<p>Original body</p>',
            'status'       => 'published',
            'published_at' => now()->subDay(),
        ]);

        Livewire::actingAs($user)
            ->test(EditNewsPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['title' => 'Updated Title'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Updated Title', $post->fresh()->title);
        $this->get('/news/'.$post->slug)->assertSee('Updated Title');
    }

    public function test_deleting_a_post_removes_it_from_the_site(): void
    {
        $user = User::factory()->create();
        $post = NewsPost::create([
            'title'        => 'To Be Deleted',
            'slug'         => 'to-be-deleted',
            'content'      => '<p>Body</p>',
            'status'       => 'published',
            'published_at' => now()->subDay(),
        ]);

        Livewire::actingAs($user)
            ->test(EditNewsPost::class, ['record' => $post->getRouteKey()])
            ->callAction('delete');

        $this->assertModelMissing($post);
        $this->get('/news/'.$post->slug)->assertNotFound();
    }

    public function test_publish_and_unpublish_table_actions_toggle_site_visibility(): void
    {
        $user = User::factory()->create();
        $post = NewsPost::create([
            'title'   => 'Draft Toggle Example',
            'slug'    => 'draft-toggle-example',
            'content' => '<p>Body</p>',
            'status'  => 'draft',
        ]);

        Livewire::actingAs($user)
            ->test(ListNewsPosts::class)
            ->callTableAction('publish', $post);

        $this->assertSame('published', $post->fresh()->status);
        $this->assertNotNull($post->fresh()->published_at);
        $this->get('/news/'.$post->slug)->assertOk()->assertSee('Draft Toggle Example');

        Livewire::actingAs($user)
            ->test(ListNewsPosts::class)
            ->callTableAction('unpublish', $post);

        $this->assertSame('draft', $post->fresh()->status);
        $this->get('/news/'.$post->slug)->assertNotFound();
    }

    /** @param array<int, string>|null $issues */
    private function draftToReview(?array $issues): NewsPost
    {
        return NewsPost::create([
            'title' => 'Written by the AI', 'content' => '<p>Body</p>', 'status' => 'draft',
            'quality_status' => NewsPost::QUALITY_NEEDS_REVIEW, 'quality_issues' => $issues,
            'source_url' => 'https://www.coindesk.com/story', 'published_at' => now()->subHour(),
        ]);
    }

    public function test_publishing_despite_remarks_asks_first_and_records_who_decided(): void
    {
        $post = $this->draftToReview(['Figure not in the source: “340%”.']);

        Livewire::actingAs(User::factory()->create())
            ->test(ListNewsPosts::class)
            ->mountTableAction('publish', $post)
            ->assertMountedActionModalSee(['Publish despite these remarks?', 'Figure not in the source: “340%”.'])
            ->callMountedTableAction();

        $this->assertSame('published', $post->fresh()->status);
        $this->assertSame(NewsPost::QUALITY_APPROVED, $post->fresh()->quality_status);
        $this->get('/news/'.$post->slug)->assertOk();
    }

    public function test_the_edit_page_shows_what_the_checks_found_and_saving_as_published_approves(): void
    {
        $post = $this->draftToReview(['The independent fact check gave no usable answer.']);

        Livewire::actingAs(User::factory()->create())
            ->test(EditNewsPost::class, ['record' => $post->getRouteKey()])
            ->assertSee('Written by AI, waiting for your review')
            ->assertSee('The independent fact check gave no usable answer.')
            ->fillForm(['status' => 'published'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertDontSee('Written by AI, waiting for your review');

        $this->assertSame(NewsPost::QUALITY_APPROVED, $post->fresh()->quality_status);
    }

    public function test_the_menu_counts_the_drafts_that_wait(): void
    {
        $this->assertNull(NewsPostResource::getNavigationBadge());

        $this->draftToReview(null);
        NewsPost::create(['title' => 'A draft of my own', 'content' => '<p>Body</p>', 'status' => 'draft']);

        $this->assertSame('1', NewsPostResource::getNavigationBadge());

        Livewire::actingAs(User::factory()->create())
            ->test(ListNewsPosts::class)
            ->filterTable('awaiting_review')
            ->assertCountTableRecords(1);
    }

    public function test_a_post_written_by_hand_has_no_review_state(): void
    {
        $post = NewsPost::create(['title' => 'By hand', 'content' => '<p>Body</p>', 'status' => 'draft']);
        $post->update(['status' => 'published']);

        $this->assertNull($post->fresh()->quality_status);
    }

    /** Guards against the same story twice, whoever adds it. */
    public function test_two_posts_cannot_have_the_same_source(): void
    {
        $this->draftToReview(null);

        $this->expectException(UniqueConstraintViolationException::class);

        NewsPost::create(['title' => 'Again', 'content' => '<p>Body</p>', 'source_url' => 'https://www.coindesk.com/story/?utm_source=rss']);
    }
}
