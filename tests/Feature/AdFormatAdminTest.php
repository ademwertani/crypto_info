<?php

namespace Tests\Feature;

use App\Filament\Resources\AdFormats\Pages\CreateAdFormat;
use App\Filament\Resources\AdFormats\Pages\EditAdFormat;
use App\Filament\Resources\AdFormats\Pages\ListAdFormats;
use App\Models\AdFormat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AdFormatResource previously had only GET-index coverage (see
 * AdvertiseTest) — no Livewire create/edit flow was ever exercised.
 */
class AdFormatAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_ad_format(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateAdFormat::class)
            ->fillForm([
                'name' => 'Sponsored Articles',
                'slug' => 'sponsored-articles',
                'description' => 'A dedicated article about your project.',
                'specs' => ['Up to 1,000 words', 'Includes 2 links'],
                'price_range' => 'Contact us for current rates',
                'sort_order' => 1,
                'status' => 'published',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('ad_formats', ['slug' => 'sponsored-articles']);
    }

    public function test_admin_can_edit_an_ad_format(): void
    {
        $user = User::factory()->create();
        $format = AdFormat::create([
            'name' => 'Banner Ads', 'slug' => 'banner-ads', 'description' => 'Old description',
            'specs' => ['728x90'], 'price_range' => '$500/mo', 'sort_order' => 2, 'status' => 'draft',
        ]);

        Livewire::actingAs($user)
            ->test(EditAdFormat::class, ['record' => $format->getRouteKey()])
            ->fillForm(['description' => 'New description'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('New description', $format->fresh()->description);
    }

    public function test_publish_and_unpublish_table_actions_toggle_status(): void
    {
        $user = User::factory()->create();
        $format = AdFormat::create([
            'name' => 'Newsletter Placement', 'slug' => 'newsletter-placement', 'description' => 'Desc',
            'specs' => ['1 slot/week'], 'price_range' => '$300/wk', 'sort_order' => 3, 'status' => 'draft',
        ]);

        Livewire::actingAs($user)
            ->test(ListAdFormats::class)
            ->callTableAction('publish', $format);

        $this->assertSame('published', $format->fresh()->status);

        Livewire::actingAs($user)
            ->test(ListAdFormats::class)
            ->callTableAction('unpublish', $format);

        $this->assertSame('draft', $format->fresh()->status);
    }

    public function test_draft_ad_formats_are_never_shown_on_the_public_advertise_page(): void
    {
        AdFormat::create([
            'name' => 'Secret Draft', 'slug' => 'secret-draft', 'description' => 'Desc',
            'specs' => ['spec'], 'price_range' => '$1', 'sort_order' => 1, 'status' => 'draft',
        ]);

        $this->get('/advertise')->assertOk()->assertDontSee('Secret Draft');
    }
}
