<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PackageImageDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_package_listing_and_details_display_seeded_catalog_images(): void
    {
        $portrait = Package::factory()->create([
            'name' => 'Essential Portrait Session',
            'slug' => 'essential-portrait-session',
            'cover_image' => null,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $couples = Package::factory()->create([
            'name' => 'Couples & Pre-Nup Session',
            'slug' => 'couples-pre-nup-session',
            'cover_image' => null,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $this->get(route('packages.index'))
            ->assertOk()
            ->assertSee(asset('images/packages/essential-portrait.webp'), false)
            ->assertSee(asset('images/packages/couples-pre-nup.webp'), false);

        // Direct navigation / page refresh to package details shows the exact package image.
        $this->get(route('packages.show', $portrait))
            ->assertOk()
            ->assertSee(asset('images/packages/essential-portrait.webp'), false);

        $this->get(route('packages.show', $couples))
            ->assertOk()
            ->assertSee(asset('images/packages/couples-pre-nup.webp'), false);
    }

    public function test_admin_pages_display_package_images_consistently(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $seeded = Package::factory()->create([
            'name' => 'Family & Milestone Studio',
            'slug' => 'family-milestone-studio',
            'cover_image' => null,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $uploadedPath = UploadedFile::fake()->image('custom-package.jpg', 1200, 800)->store('covers', 'public');
        $custom = Package::factory()->create([
            'name' => 'Editorial Studio Package',
            'slug' => 'editorial-studio-package',
            'cover_image' => $uploadedPath,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee(asset('images/packages/family-milestone.webp'), false)
            ->assertSee(asset('storage/'.$uploadedPath), false);

        $this->actingAs($admin)
            ->get(route('admin.packages.show', $seeded))
            ->assertOk()
            ->assertSee(asset('images/packages/family-milestone.webp'), false);

        $this->actingAs($admin)
            ->get(route('admin.packages.show', $custom))
            ->assertOk()
            ->assertSee(asset('storage/'.$uploadedPath), false);

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $custom))
            ->assertOk()
            ->assertSee(asset('storage/'.$uploadedPath), false);
    }

    public function test_multiple_packages_display_their_own_distinct_images(): void
    {
        Storage::fake('public');

        $pathA = UploadedFile::fake()->image('package-a.jpg', 800, 600)->store('covers', 'public');
        $pathB = UploadedFile::fake()->image('package-b.jpg', 800, 600)->store('covers', 'public');

        $packageA = Package::factory()->create([
            'name' => 'Package Alpha',
            'slug' => 'package-alpha',
            'cover_image' => $pathA,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $packageB = Package::factory()->create([
            'name' => 'Package Beta',
            'slug' => 'package-beta',
            'cover_image' => $pathB,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $this->get(route('packages.show', $packageA))
            ->assertOk()
            ->assertSee(asset('storage/'.$pathA), false);

        $this->get(route('packages.show', $packageB))
            ->assertOk()
            ->assertSee(asset('storage/'.$pathB), false);

        $this->assertNotSame($packageA->cover_url, $packageB->cover_url);
    }

    public function test_uploading_and_updating_package_image_updates_client_and_admin_details(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        // Create package with uploaded cover image
        $firstFile = UploadedFile::fake()->image('first-cover.jpg', 1200, 800);
        $this->actingAs($admin)
            ->post(route('admin.packages.store'), [
                'name' => 'Studio Spotlight',
                'price' => 4500,
                'duration_minutes' => 60,
                'description' => 'Custom studio package',
                'is_active' => '1',
                'is_archived' => '0',
                'cover_image' => $firstFile,
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package = Package::query()->where('slug', 'studio-spotlight')->firstOrFail();
        $firstPath = $package->cover_image;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee(asset('storage/'.$firstPath), false);

        // Update package with a new cover image
        $secondFile = UploadedFile::fake()->image('second-cover.webp', 1200, 800);
        $this->actingAs($admin)
            ->put(route('admin.packages.update', $package), [
                'name' => 'Studio Spotlight',
                'price' => 4800,
                'duration_minutes' => 60,
                'description' => 'Updated studio package',
                'is_active' => '1',
                'is_archived' => '0',
                'cover_image' => $secondFile,
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $secondPath = $package->cover_image;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee(asset('storage/'.$secondPath), false)
            ->assertDontSee(asset('storage/'.$firstPath), false);

        $this->actingAs($admin)
            ->get(route('admin.packages.show', $package))
            ->assertOk()
            ->assertSee(asset('storage/'.$secondPath), false);
    }

    public function test_missing_or_deleted_package_image_falls_back_to_placeholder(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->assertFileExists(public_path('images/package-placeholder.svg'));

        $withoutImage = Package::factory()->create([
            'name' => 'Minimalist Session',
            'slug' => 'minimalist-session',
            'cover_image' => null,
            'is_active' => true,
            'is_archived' => false,
        ]);

        $brokenImage = Package::factory()->create([
            'name' => 'Broken Image Session',
            'slug' => 'broken-image-session',
            'cover_image' => 'covers/does-not-exist.jpg',
            'is_active' => true,
            'is_archived' => false,
        ]);

        $placeholderUrl = asset('images/package-placeholder.svg');

        $this->get(route('packages.show', $withoutImage))
            ->assertOk()
            ->assertSee($placeholderUrl, false);

        $this->get(route('packages.show', $brokenImage))
            ->assertOk()
            ->assertSee($placeholderUrl, false)
            ->assertDontSee('covers/does-not-exist.jpg', false);

        $this->actingAs($admin)
            ->get(route('admin.packages.show', $brokenImage))
            ->assertOk()
            ->assertSee($placeholderUrl, false)
            ->assertDontSee('covers/does-not-exist.jpg', false);
    }
}
