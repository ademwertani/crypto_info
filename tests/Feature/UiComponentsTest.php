<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The building blocks of resources/views/components/ui. */
class UiComponentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    public function test_a_button_is_a_link_only_when_it_goes_somewhere(): void
    {
        $this->blade('<x-ui.button>Save</x-ui.button>')
            ->assertSee('<button type="button" class="btn btn-primary">Save</button>', false);

        $this->blade('<x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>')
            ->assertSee('<button type="submit" class="btn btn-danger btn-sm">Delete</button>', false);

        $this->blade('<x-ui.button href="/blog" variant="secondary" class="mt-4">Blog</x-ui.button>')
            ->assertSee('<a href="/blog" class="btn btn-secondary mt-4">Blog</a>', false);
    }

    public function test_a_field_announces_its_hint_and_its_error(): void
    {
        $field = '<x-ui.field id="mail" name="email" label="Email" type="email" hint="Never shared" required />';

        $this->withViewErrors([])->blade($field)
            ->assertSee('<label for="mail" class="field-label">Email</label>', false)
            ->assertSee('aria-describedby="mail-hint"', false)
            ->assertDontSee('aria-invalid', false);

        $this->withViewErrors(['email' => 'This email is not valid.'])->blade($field)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="mail-error mail-hint"', false)
            ->assertSee('<p id="mail-error" class="field-error">This email is not valid.</p>', false);
    }

    public function test_the_menu_marks_the_current_page(): void
    {
        $this->get(route('blog.index'))->assertOk()
            ->assertSee('<a href="'.route('blog.index').'"  aria-current="page"  class="nav-tab">', false);
    }

    public function test_breadcrumbs_are_not_escaped_twice(): void
    {
        $this->get(route('market.fear-greed'))->assertOk()
            ->assertSee('aria-current="page">Fear &amp; Greed Index</li>', false)
            ->assertDontSee('&amp;amp;', false);
    }

    public function test_the_ad_scripts_are_on_every_page(): void
    {
        $this->get(route('pages.about'))->assertOk()
            ->assertSee('adsbygoogle.js?client=ca-pub-8794687578753451', false);

        $this->assertStringContainsString('pub-8794687578753451', (string) file_get_contents(public_path('ads.txt')));
    }
}
