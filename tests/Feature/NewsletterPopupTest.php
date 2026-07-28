<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterPopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_popup_markup_and_translated_copy_render_on_a_normal_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(__('newsletter.popup_title'));
        // Not an article page — the popup is allowed to auto-arm on mobile too.
        $response->assertSee('newsletterPopup.init(false)', false);
    }

    public function test_popup_is_flagged_as_suppressible_on_an_article_page(): void
    {
        $post = NewsPost::create([
            'title' => 'Some Market Update', 'slug' => 'some-market-update', 'content' => '<p>...</p>',
            'category' => 'market', 'status' => 'published', 'published_at' => now(),
        ]);

        $response = $this->get('/news/'.$post->slug);

        $response->assertOk();
        // isArticlePage=true — resources/js/app.js is the one that combines
        // this with the mobile-viewport check at runtime (not testable from
        // a server-rendered response), but the server-side half of the gate
        // has to reach the page correctly or the JS-side check never runs.
        $response->assertSee('newsletterPopup.init(true)', false);
    }

    public function test_popup_is_suppressed_immediately_after_subscribing_via_any_form(): void
    {
        $response = $this->withSession(['newsletter_sent' => true])->get('/');

        $response->assertOk();
        $response->assertSee('newsletterPopup.subscribed()', false);
    }
}
