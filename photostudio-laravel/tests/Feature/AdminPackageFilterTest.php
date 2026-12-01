<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPackageFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_packages_page_renders_automatic_filter_controls_without_filter_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.packages.index'));

        $response->assertOk();
        $response->assertSee('All Packages');
        $response->assertSee('Active Only');
        $response->assertSee('Inactive Only');
        $response->assertSee('Archived');
        $response->assertDontSee('>Filter<', false);
    }

    public function test_status_filter_returns_matching_packages(): void
    {
        Package::factory()->create(['name' => 'Active Portrait', 'is_active' => true, 'is_archived' => false]);
        Package::factory()->inactive()->create(['name' => 'Inactive Studio']);
        Package::factory()->archived()->create(['name' => 'Archived Legacy']);

        $this->actingAs($this->admin)
            ->get(route('admin.packages.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Active Portrait')
            ->assertDontSee('Inactive Studio')
            ->assertDontSee('Archived Legacy');

        $this->actingAs($this->admin)
            ->get(route('admin.packages.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Inactive Studio')
            ->assertDontSee('Active Portrait')
            ->assertDontSee('Archived Legacy');

        $this->actingAs($this->admin)
            ->get(route('admin.packages.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Archived Legacy')
            ->assertDontSee('Active Portrait')
            ->assertDontSee('Inactive Studio');
    }

    public function test_combined_search_by_name_or_description_and_status_works_via_ajax(): void
    {
        Package::factory()->create([
            'name' => 'Essential Portrait Session',
            'description' => 'Studio headshots',
            'is_active' => true,
            'is_archived' => false,
        ]);
        Package::factory()->create([
            'name' => 'Family Studio',
            'description' => 'Classic portrait photography for families',
            'is_active' => true,
            'is_archived' => false,
        ]);
        Package::factory()->inactive()->create([
            'name' => 'Inactive Portrait',
            'description' => 'Should be excluded when filtering active only',
        ]);

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.packages.index', ['search' => 'portrait', 'status' => 'active']));

        $response->assertOk();
        $response->assertSee('Essential Portrait Session');
        $response->assertSee('Family Studio');
        $response->assertDontSee('Inactive Portrait');
        $response->assertDontSee('<html', false);
    }
}
