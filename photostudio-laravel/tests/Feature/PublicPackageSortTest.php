<?php

namespace Tests\Feature;

use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicPackageSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_packages_page_renders_seven_accessible_sort_options_in_exact_order(): void
    {
        Package::factory()->create(['name' => 'Alpha Portrait', 'is_active' => true, 'is_archived' => false]);

        $response = $this->get(route('packages.index'));

        $response->assertOk();
        $response->assertSee('id="packageSortDropdown"', false);
        $response->assertSee('aria-haspopup="listbox"', false);
        $response->assertSee('role="listbox"', false);
        $response->assertSeeInOrder([
            'Featured',
            'Price: Low to High',
            'Price: High to Low',
            'Name: A to Z',
            'Name: Z to A',
            'Longest Session',
            'Newest',
        ]);
    }

    public function test_package_catalog_uses_the_matching_optimized_photography_assets(): void
    {
        $photos = [
            'essential-portrait-session' => [
                'name' => 'Essential Portrait Session',
                'file' => 'essential-portrait.webp',
                'alt' => 'Professional Filipino portrait in a softly lit cream photography studio.',
            ],
            'couples-pre-nup-session' => [
                'name' => 'Couples & Pre-Nup Session',
                'file' => 'couples-pre-nup.webp',
                'alt' => 'Filipino couple sharing a relaxed, romantic moment outdoors at golden hour.',
            ],
            'family-milestone-studio' => [
                'name' => 'Family & Milestone Studio',
                'file' => 'family-milestone.webp',
                'alt' => 'Filipino family sharing a warm smile in an elegant studio portrait.',
            ],
            'intimate-wedding-coverage' => [
                'name' => 'Intimate Wedding & Civil Rite Coverage',
                'file' => 'intimate-wedding.webp',
                'alt' => 'Filipino bride and groom in an intimate wedding portrait with natural light.',
            ],
            'vintage-studio-legacy-archived' => [
                'name' => 'Vintage Studio Legacy',
                'file' => 'vintage-studio-legacy.webp',
                'alt' => 'Timeless Filipino studio portrait in vintage-inspired warm sepia tones.',
            ],
        ];

        foreach ($photos as $slug => $photo) {
            Package::factory()->create([
                'name' => $photo['name'],
                'slug' => $slug,
                'is_active' => true,
                'is_archived' => false,
            ]);
        }

        $response = $this->get(route('packages.index'));

        $response->assertOk();
        foreach ($photos as $photo) {
            $response->assertSee(asset('images/packages/'.$photo['file']), false);
            $response->assertSee('alt="'.$photo['alt'].'"', false);
            $this->assertFileExists(public_path('images/packages/'.$photo['file']));
        }
    }

    public function test_all_seven_sorting_options_and_tie_breakers_work_accurately(): void
    {
        $alpha = Package::factory()->create([
            'name' => 'Alpha Studio',
            'price' => 5000,
            'duration_minutes' => 120,
            'created_at' => Carbon::parse('2026-11-10 10:00:00'),
        ]);
        $bravo = Package::factory()->create([
            'name' => 'Bravo Studio',
            'price' => 5000,
            'duration_minutes' => 120,
            'created_at' => Carbon::parse('2026-11-20 10:00:00'),
        ]);
        $charlie = Package::factory()->create([
            'name' => 'Charlie Budget',
            'price' => 3000,
            'duration_minutes' => 60,
            'created_at' => Carbon::parse('2026-11-25 10:00:00'),
        ]);
        $delta = Package::factory()->create([
            'name' => 'Delta Deluxe',
            'price' => 9000,
            'duration_minutes' => 240,
            'created_at' => Carbon::parse('2026-11-05 10:00:00'),
        ]);
        $zeroDuration = Package::factory()->create([
            'name' => 'Zero Duration Session',
            'price' => 4000,
            'duration_minutes' => 0,
            'created_at' => Carbon::parse('2026-11-25 10:00:00'),
        ]);

        // Archived and inactive packages must never appear
        Package::factory()->inactive()->create(['name' => 'Inactive Hidden', 'price' => 1000]);
        Package::factory()->archived()->create(['name' => 'Archived Hidden', 'price' => 1000]);

        // 1. Featured (default: price asc, then name asc)
        $this->get(route('packages.index', ['sort' => 'featured']))
            ->assertOk()
            ->assertDontSee('Inactive Hidden')
            ->assertDontSee('Archived Hidden')
            ->assertSeeInOrder([$charlie->name, $zeroDuration->name, $alpha->name, $bravo->name, $delta->name]);

        // 2. Price: Low to High (identical prices sorted A-Z)
        $this->get(route('packages.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$charlie->name, $zeroDuration->name, $alpha->name, $bravo->name, $delta->name]);

        // 3. Price: High to Low (identical prices sorted A-Z)
        $this->get(route('packages.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([$delta->name, $alpha->name, $bravo->name, $zeroDuration->name, $charlie->name]);

        // 4. Name: A to Z
        $this->get(route('packages.index', ['sort' => 'name_asc']))
            ->assertOk()
            ->assertSeeInOrder([$alpha->name, $bravo->name, $charlie->name, $delta->name, $zeroDuration->name]);

        // 5. Name: Z to A
        $this->get(route('packages.index', ['sort' => 'name_desc']))
            ->assertOk()
            ->assertSeeInOrder([$zeroDuration->name, $delta->name, $charlie->name, $bravo->name, $alpha->name]);

        // 6. Longest Session (duration desc, identical durations A-Z, 0/invalid durations last)
        $this->get(route('packages.index', ['sort' => 'duration']))
            ->assertOk()
            ->assertSeeInOrder([$delta->name, $alpha->name, $bravo->name, $charlie->name, $zeroDuration->name]);

        // 7. Newest (created_at desc, identical timestamps A-Z)
        $this->get(route('packages.index', ['sort' => 'newest']))
            ->assertOk()
            ->assertSeeInOrder([$charlie->name, $zeroDuration->name, $bravo->name, $alpha->name, $delta->name]);
    }

    public function test_search_and_sort_work_together_via_ajax_and_show_empty_state(): void
    {
        Package::factory()->create([
            'name' => 'Essential Portrait',
            'description' => 'Solo portrait session',
            'price' => 3500,
        ]);
        Package::factory()->create([
            'name' => 'Premium Portrait',
            'description' => 'Extended portrait session',
            'price' => 8500,
        ]);
        Package::factory()->create([
            'name' => 'Wedding Coverage',
            'description' => 'Full ceremony coverage',
            'price' => 15000,
        ]);

        // Combined search + price_desc via AJAX
        $ajaxResponse = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('packages.index', ['q' => 'portrait', 'sort' => 'price_desc']));

        $ajaxResponse->assertOk();
        $ajaxResponse->assertDontSee('<html', false);
        $ajaxResponse->assertDontSee('Wedding Coverage');
        $ajaxResponse->assertSeeInOrder(['Premium Portrait', 'Essential Portrait']);

        // Empty state
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('packages.index', ['q' => 'nonexistent-xyz', 'sort' => 'newest']))
            ->assertOk()
            ->assertSee('No packages match that search');
    }
}
