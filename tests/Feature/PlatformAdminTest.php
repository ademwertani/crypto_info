<?php

namespace Tests\Feature;

use App\Filament\Resources\PlatformComparisons\Pages\CreatePlatformComparison;
use App\Filament\Resources\PlatformComparisons\Pages\EditPlatformComparison;
use App\Filament\Resources\PlatformComparisons\Pages\ListPlatformComparisons;
use App\Filament\Resources\Platforms\Pages\CreatePlatform;
use App\Filament\Resources\Platforms\Pages\EditPlatform;
use App\Filament\Resources\Platforms\Pages\ListPlatforms;
use App\Models\Platform;
use App\Models\PlatformComparison;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PlatformResource and PlatformComparisonResource previously had only
 * GET-index coverage (see PlatformComparisonTest) — no Livewire create/edit
 * flow was ever exercised. This covers the actual Filament CRUD surface.
 */
class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    private function platform(array $overrides = []): Platform
    {
        static $n = 0;
        $n++;

        return Platform::create(array_merge([
            'name' => "Exchange {$n}",
            'slug' => "exchange-{$n}",
            'type' => 'exchange',
            'best_for' => 'Beginners',
            'pros' => ['Low fees'],
            'cons' => ['Limited coins'],
            'status' => 'published',
        ], $overrides));
    }

    // --- PlatformResource -----------------------------------------------------

    public function test_admin_can_create_a_platform(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreatePlatform::class)
            ->fillForm([
                'name' => 'Binance',
                'slug' => 'binance',
                'type' => 'exchange',
                'best_for' => 'Low fees',
                'pros' => ['Deep liquidity', 'Low fees'],
                'cons' => ['Complex UI'],
                'status' => 'published',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('platforms', ['slug' => 'binance', 'name' => 'Binance']);
    }

    public function test_admin_can_edit_a_platform(): void
    {
        $user = User::factory()->create();
        $platform = $this->platform(['name' => 'Old Name']);

        Livewire::actingAs($user)
            ->test(EditPlatform::class, ['record' => $platform->getRouteKey()])
            ->fillForm(['name' => 'New Name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('New Name', $platform->fresh()->name);
    }

    public function test_platform_publish_and_unpublish_table_actions_toggle_status(): void
    {
        $user = User::factory()->create();
        $platform = $this->platform(['status' => 'draft']);

        Livewire::actingAs($user)
            ->test(ListPlatforms::class)
            ->callTableAction('publish', $platform);

        $this->assertSame('published', $platform->fresh()->status);

        Livewire::actingAs($user)
            ->test(ListPlatforms::class)
            ->callTableAction('unpublish', $platform);

        $this->assertSame('draft', $platform->fresh()->status);
    }

    public function test_deleting_a_platform_cascades_to_its_comparisons(): void
    {
        $user = User::factory()->create();
        $a = $this->platform();
        $b = $this->platform();
        $comparison = PlatformComparison::create([
            'platform_a_id' => $a->id, 'platform_b_id' => $b->id,
            'slug' => "{$a->slug}-vs-{$b->slug}", 'verdict_html' => '<p>Verdict</p>',
            'status' => 'published', 'published_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(EditPlatform::class, ['record' => $a->getRouteKey()])
            ->callAction('delete');

        $this->assertModelMissing($a);
        // Documents existing DB-level cascadeOnDelete() behaviour (see
        // platform_comparisons migration) — deleting a referenced platform
        // silently removes its comparisons too, with no in-UI warning.
        $this->assertModelMissing($comparison);
    }

    // --- PlatformComparisonResource --------------------------------------------

    public function test_admin_can_create_a_platform_comparison(): void
    {
        $user = User::factory()->create();
        $a = $this->platform(['name' => 'Binance', 'slug' => 'binance']);
        $b = $this->platform(['name' => 'Bybit', 'slug' => 'bybit']);

        Livewire::actingAs($user)
            ->test(CreatePlatformComparison::class)
            ->fillForm([
                'platform_a_id' => $a->id,
                'platform_b_id' => $b->id,
                'slug' => 'binance-vs-bybit',
                'status' => 'published',
                'published_at' => now(),
                'verdict_html' => '<p>Both are solid, pick based on your fee sensitivity.</p>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('platform_comparisons', [
            'platform_a_id' => $a->id,
            'platform_b_id' => $b->id,
            'slug' => 'binance-vs-bybit',
        ]);
    }

    public function test_admin_can_edit_a_platform_comparison(): void
    {
        $user = User::factory()->create();
        $a = $this->platform();
        $b = $this->platform();
        $comparison = PlatformComparison::create([
            'platform_a_id' => $a->id, 'platform_b_id' => $b->id,
            'slug' => "{$a->slug}-vs-{$b->slug}", 'verdict_html' => '<p>Old verdict</p>',
            'status' => 'draft', 'published_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(EditPlatformComparison::class, ['record' => $comparison->getRouteKey()])
            ->fillForm(['verdict_html' => '<p>New verdict</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('<p>New verdict</p>', $comparison->fresh()->verdict_html);
    }

    public function test_platform_comparison_publish_action_sets_published_at_when_empty(): void
    {
        $user = User::factory()->create();
        $a = $this->platform();
        $b = $this->platform();
        $comparison = PlatformComparison::create([
            'platform_a_id' => $a->id, 'platform_b_id' => $b->id,
            'slug' => "{$a->slug}-vs-{$b->slug}", 'verdict_html' => '<p>Verdict</p>',
            'status' => 'draft', 'published_at' => null,
        ]);

        Livewire::actingAs($user)
            ->test(ListPlatformComparisons::class)
            ->callTableAction('publish', $comparison);

        $comparison->refresh();
        $this->assertSame('published', $comparison->status);
        $this->assertNotNull($comparison->published_at);
    }

    public function test_platform_comparison_unpublish_action_reverts_to_draft(): void
    {
        $user = User::factory()->create();
        $a = $this->platform();
        $b = $this->platform();
        $comparison = PlatformComparison::create([
            'platform_a_id' => $a->id, 'platform_b_id' => $b->id,
            'slug' => "{$a->slug}-vs-{$b->slug}", 'verdict_html' => '<p>Verdict</p>',
            'status' => 'published', 'published_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(ListPlatformComparisons::class)
            ->callTableAction('unpublish', $comparison);

        $this->assertSame('draft', $comparison->fresh()->status);
    }
}
