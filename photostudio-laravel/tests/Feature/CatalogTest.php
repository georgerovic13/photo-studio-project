<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_admin_can_create_package_with_selected_services_from_catalog(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create(['name' => 'Retouched Portrait']);

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Add Package')
            ->assertSee('selected_services[]');

        $response = $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => 'Portrait Plus',
            'description' => 'A portrait package with one included service.',
            'price' => '3500.00',
            'duration_minutes' => 60,
            'selected_services' => [$service->id],
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('admin.packages.index'));
        $response->assertSessionHas('success', 'Package "Portrait Plus" created.');

        $package = Package::query()->where('slug', 'portrait-plus')->firstOrFail();
        $this->assertFalse($package->is_active);
        $this->assertSame(1, $package->services()->firstOrFail()->pivot->included_quantity);
    }

    public function test_package_catalog_creation_rejects_invalid_package_values_and_services(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->from(route('admin.packages.index'))->post(route('admin.packages.store'), [
            'name' => '',
            'price' => '-1',
            'duration_minutes' => 15,
            'selected_services' => [999999],
            'is_active' => 'enabled',
        ]);

        $response->assertRedirect(route('admin.packages.index'));
        $response->assertSessionHasErrors(['name', 'price', 'duration_minutes', 'selected_services.0', 'is_active']);
        $this->assertDatabaseCount('packages', 0);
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

    public function test_admin_can_permanently_delete_an_unbooked_package(): void
    {
        $admin = User::factory()->admin()->create();
        Storage::fake('public');
        Storage::disk('public')->put('covers/disposable.jpg', 'image');
        $package = Package::factory()->create([
            'name' => 'Disposable Package',
            'cover_image' => 'covers/disposable.jpg',
        ]);
        $service = Service::factory()->create();
        $package->services()->attach($service);

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Delete Package?')
            ->assertSee('Confirm Delete')
            ->assertSee('data-delete-package');

        $response = $this->actingAs($admin)
            ->from(route('admin.packages.index', ['search' => 'Disposable Package']))
            ->delete(route('admin.packages.destroy', $package));

        $response->assertRedirect(route('admin.packages.index', ['search' => 'Disposable Package']));
        $response->assertSessionHas('success', 'Package "Disposable Package" permanently deleted.');
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
        $this->assertDatabaseMissing('package_service', [
            'package_id' => $package->id,
            'service_id' => $service->id,
        ]);
        Storage::disk('public')->assertMissing('covers/disposable.jpg');
        $this->actingAs($admin)
            ->get(route('admin.packages.index', ['search' => 'Disposable Package']))
            ->assertDontSee('data-package-name="Disposable Package"')
            ->assertSee('No packages found matching your criteria.');
    }

    public function test_admin_cannot_delete_a_package_with_existing_bookings(): void
    {
        $admin = User::factory()->admin()->create();
        $package = Package::factory()->create(['name' => 'Booked Package']);
        $booking = Booking::factory()->create(['package_id' => $package->id]);

        $response = $this->actingAs($admin)
            ->from(route('admin.packages.index'))
            ->delete(route('admin.packages.destroy', $package));

        $response->assertRedirect(route('admin.packages.index'));
        $response->assertSessionHas('error', 'Package "Booked Package" has existing bookings and cannot be permanently deleted. Archive it instead to preserve booking history.');
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'package_id' => $package->id]);
    }
}
