<?php

namespace Tests\Feature;

use App\Models\MoneyPage;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RedirectTest extends TestCase
{
    use RefreshDatabase;

    private function makeGuide(array $overrides = []): MoneyPage
    {
        return MoneyPage::create(array_merge([
            'type' => 'buy_asset', 'cluster' => 'buy-assets',
            'h1' => 'How to Buy Bitcoin in 2026', 'slug' => 'how-to-buy-bitcoin-in-2026',
            'body_html' => '<p>Body</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        ], $overrides));
    }

    public function test_a_guide_with_no_redirect_still_404s_normally(): void
    {
        $this->get('/guides/does-not-exist')->assertNotFound();
    }

    public function test_an_old_guide_slug_redirects_to_its_current_equivalent(): void
    {
        $this->makeGuide();

        Redirect::create([
            'from_path' => '/guides/how-to-buy-bitcoin-a-complete-beginners-guide',
            'to_path' => '/guides/how-to-buy-bitcoin-in-2026',
        ]);

        $response = $this->get('/guides/how-to-buy-bitcoin-a-complete-beginners-guide');

        $response->assertRedirect('/guides/how-to-buy-bitcoin-in-2026');
        $response->assertStatus(301);
    }

    public function test_a_redirect_to_a_still_missing_target_404s_at_the_target_not_silently(): void
    {
        // Deliberately no MoneyPage created for the target — this is the
        // realistic case right after Phase 1 (mechanism built, waves not
        // generated yet): the redirect fires, but the destination itself
        // 404s until that page actually exists. Never a silent failure.
        Redirect::create([
            'from_path' => '/guides/old-slug',
            'to_path' => '/guides/not-generated-yet',
        ]);

        $this->get('/guides/old-slug')->assertRedirect('/guides/not-generated-yet');
        $this->get('/guides/not-generated-yet')->assertNotFound();
    }

    public function test_a_redirect_can_be_302_instead_of_the_301_default(): void
    {
        $this->makeGuide();

        Redirect::create([
            'from_path' => 'guides/temporarily-moved',
            'to_path' => 'guides/how-to-buy-bitcoin-in-2026',
            'status_code' => 302,
        ]);

        $this->get('/guides/temporarily-moved')->assertRedirect('/guides/how-to-buy-bitcoin-in-2026')->assertStatus(302);
    }

    public function test_leading_slashes_are_normalized_so_from_and_to_paths_match_consistently(): void
    {
        $redirect = Redirect::create([
            'from_path' => '/guides/old',
            'to_path' => '/guides/new',
        ]);

        $this->assertSame('guides/old', $redirect->from_path);
        $this->assertSame('guides/new', $redirect->to_path);
    }

    public function test_a_redirect_cannot_point_to_itself(): void
    {
        $this->expectException(ValidationException::class);

        Redirect::create(['from_path' => 'guides/same', 'to_path' => 'guides/same']);
    }

    public function test_a_redirect_cannot_target_a_path_that_is_itself_an_old_redirected_path(): void
    {
        Redirect::create(['from_path' => 'guides/a', 'to_path' => 'guides/b']);

        $this->expectException(ValidationException::class);

        // Would create a chain: a -> b -> c
        Redirect::create(['from_path' => 'guides/b', 'to_path' => 'guides/c']);
    }

    public function test_two_different_old_paths_can_both_redirect_to_the_same_destination(): void
    {
        // Not a chain — two old/duplicate URLs consolidated onto one
        // current page is normal, valid redirect usage.
        Redirect::create(['from_path' => 'guides/a', 'to_path' => 'guides/final']);
        $second = Redirect::create(['from_path' => 'guides/c', 'to_path' => 'guides/final']);

        $this->assertTrue($second->exists);
    }

    public function test_a_redirect_cannot_be_created_that_would_be_shadowed_by_an_existing_redirect_from_its_own_target(): void
    {
        Redirect::create(['from_path' => 'guides/b', 'to_path' => 'guides/c']);

        $this->expectException(ValidationException::class);

        // Would create a chain: a -> b -> c (b is already a redirect source)
        Redirect::create(['from_path' => 'guides/a', 'to_path' => 'guides/b']);
    }
}
