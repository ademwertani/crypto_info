<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterPopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_newsletter_popup_never_appears_on_a_normal_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee(__('newsletter.popup_title'));
        $response->assertDontSee('newsletterPopup', false);
    }

    public function test_newsletter_popup_never_appears_on_an_article_page(): void
    {
        $post = NewsPost::create([
            'title' => 'Some Market Update', 'slug' => 'some-market-update', 'content' => '<p>...</p>',
            'category' => 'market', 'status' => 'published', 'published_at' => now(),
        ]);

        $response = $this->get('/news/'.$post->slug);

        $response->assertOk();
        $response->assertDontSee(__('newsletter.popup_title'));
        $response->assertDontSee('newsletterPopup', false);
    }
}
