<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_only_shows_active_and_non_archived_packages(): void
    {
        $activePackage = Package::factory()->create(['name' => 'Active Headshots', 'is_active' => true, 'is_archived' => false]);
        $inactivePackage = Package::factory()->inactive()->create(['name' => 'Hidden Session']);
        $archivedPackage = Package::factory()->archived()->create(['name' => 'Old Legacy Package']);

        $response = $this->get(route('packages.index'));

        $response->assertStatus(200);
        $response->assertSee('Active Headshots');
        $response->assertDontSee('Hidden Session');
        $response->assertDontSee('Old Legacy Package');
    }

    public function test_admin_can_create_package_with_inclusions(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create(['is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => 'Newborn & Maternity Glow',
            'price' => 8500.00,
            'duration_minutes' => 90,
            'description' => 'Gentle session for parents and babies.',
            'is_active' => '1',
            'is_archived' => '0',
            'inclusions' => [
                $service->id => 5,
            ],
        ]);

        $response->assertRedirect(route('admin.packages.index'));

        $package = Package::query()->where('slug', 'newborn-maternity-glow')->first();
        $this->assertNotNull($package);
        $this->assertEquals('8500.00', $package->price);
        $this->assertCount(1, $package->services);
        $this->assertEquals(5, $package->services->first()->pivot->included_quantity);
    }

    public function test_admin_can_toggle_package_active_state(): void
    {
        $admin = User::factory()->admin()->create();
        $package = Package::factory()->create(['is_active' => true]);

        $response = $this->actingAs($admin)->patch(route('admin.packages.toggle', $package));

        $response->assertRedirect();
        $this->assertFalse($package->fresh()->is_active);

        // Toggle back to active
        $this->actingAs($admin)->patch(route('admin.packages.toggle', $package));
        $this->assertTrue($package->fresh()->is_active);
    }

    public function test_admin_can_archive_package(): void
    {
        $admin = User::factory()->admin()->create();
        $package = Package::factory()->create(['is_active' => true, 'is_archived' => false]);

        $response = $this->actingAs($admin)->patch(route('admin.packages.archive', $package));

        $response->assertRedirect();
        $fresh = $package->fresh();
        $this->assertTrue($fresh->is_archived);
        $this->assertFalse($fresh->is_active);
    }
}
