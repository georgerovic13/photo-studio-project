<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminBookingFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_bookings_page_renders_updated_filters_and_sort_button_without_filter_button(): void
    {
        $package = Package::factory()->create(['name' => 'Essential Portrait Session']);

        $response = $this->actingAs($this->admin)->get(route('admin.bookings.index'));

        $response->assertOk();
        $response->assertSee('Search reference, client name, or package...');
        $response->assertSee('All Packages');
        $response->assertSee($package->name);
        $response->assertSee('Build Your Own');
        $response->assertSee('All Payments');
        $response->assertSee('Fully Paid');
        $response->assertSee('Partially Paid');
        $response->assertSee('Unpaid');
        $response->assertSee('Newest to Oldest');
        $response->assertSee('id="bookingDateFilter"', false);
        $response->assertDontSee('id="bookingToDate"', false);
        $response->assertDontSee('name="to"', false);
        $response->assertDontSee('>Filter<', false);
        $response->assertDontSee('All statuses');
    }

    public function test_search_filters_by_reference_client_full_name_and_package_name(): void
    {
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
        $juan = User::factory()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
        $portraitPkg = Package::factory()->create(['name' => 'Essential Portrait Session']);
        $weddingPkg = Package::factory()->create(['name' => 'Intimate Wedding Coverage']);

        $b1 = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-MARIA',
            'client_id' => $maria->id,
            'package_id' => $portraitPkg->id,
        ]);
        $b2 = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-JUAN',
            'client_id' => $juan->id,
            'package_id' => $weddingPkg->id,
        ]);

        // Search by full client name
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['q' => 'maria santos']))
            ->assertOk()
            ->assertSee($b1->booking_reference)
            ->assertDontSee($b2->booking_reference);

        // Search by reference
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['q' => 'JUAN']))
            ->assertOk()
            ->assertSee($b2->booking_reference)
            ->assertDontSee($b1->booking_reference);

        // Search by package name
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['q' => 'wedding']))
            ->assertOk()
            ->assertSee($b2->booking_reference)
            ->assertDontSee($b1->booking_reference);
    }

    public function test_package_and_payment_status_filters_work_individually(): void
    {
        $portraitPkg = Package::factory()->create(['name' => 'Essential Portrait Session']);
        $weddingPkg = Package::factory()->create(['name' => 'Intimate Wedding Coverage']);

        $paidBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-PAID',
            'package_id' => $portraitPkg->id,
            'total_amount' => 5000,
        ]);
        Payment::create([
            'booking_id' => $paidBooking->id,
            'amount' => 5000,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        $partialBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-PART',
            'package_id' => $portraitPkg->id,
            'total_amount' => 5000,
        ]);
        Payment::create([
            'booking_id' => $partialBooking->id,
            'amount' => 1500,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-12-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        $unpaidBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-UNPD',
            'package_id' => $weddingPkg->id,
            'total_amount' => 5000,
        ]);

        $byoBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-BYO1',
            'package_id' => null,
            'total_amount' => 3000,
        ]);

        // Package filter
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['package' => $portraitPkg->id]))
            ->assertOk()
            ->assertSee('PS-20261201-PAID')
            ->assertSee('PS-20261201-PART')
            ->assertDontSee('PS-20261201-UNPD')
            ->assertDontSee('PS-20261201-BYO1');

        // Build Your Own filter
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['package' => 'build_your_own']))
            ->assertOk()
            ->assertSee('PS-20261201-BYO1')
            ->assertDontSee('PS-20261201-PAID');

        // Payment filters
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['payment' => 'paid']))
            ->assertOk()
            ->assertSee('PS-20261201-PAID')
            ->assertDontSee('PS-20261201-PART')
            ->assertDontSee('PS-20261201-UNPD');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['payment' => 'partial']))
            ->assertOk()
            ->assertSee('PS-20261201-PART')
            ->assertDontSee('PS-20261201-PAID')
            ->assertDontSee('PS-20261201-UNPD');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['payment' => 'unpaid']))
            ->assertOk()
            ->assertSee('PS-20261201-UNPD')
            ->assertDontSee('PS-20261201-PAID')
            ->assertDontSee('PS-20261201-PART');
    }

    public function test_exact_date_combined_filters_and_created_at_sorting_work_via_ajax(): void
    {
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
        $package = Package::factory()->create(['name' => 'Essential Portrait Session']);

        $olderBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-OLD1',
            'client_id' => $maria->id,
            'package_id' => $package->id,
            'status' => BookingStatus::Approved,
            'session_date' => '2026-12-05',
            'total_amount' => 4000,
            'created_at' => Carbon::parse('2026-11-01 09:00:00'),
        ]);
        Payment::create([
            'booking_id' => $olderBooking->id,
            'amount' => 1000,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-11-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        $newerBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-NEW2',
            'client_id' => $maria->id,
            'package_id' => $package->id,
            'status' => BookingStatus::Approved,
            'session_date' => '2026-12-05',
            'total_amount' => 4000,
            'created_at' => Carbon::parse('2026-11-25 14:00:00'),
        ]);
        Payment::create([
            'booking_id' => $newerBooking->id,
            'amount' => 1000,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-11-25',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        $otherDateBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261210-OTH3',
            'client_id' => $maria->id,
            'package_id' => $package->id,
            'status' => BookingStatus::Approved,
            'session_date' => '2026-12-10',
            'total_amount' => 4000,
            'created_at' => Carbon::parse('2026-11-28 10:00:00'),
        ]);

        $params = [
            'status' => 'approved',
            'q' => 'Maria Santos',
            'package' => $package->id,
            'payment' => 'partial',
            'date' => '2026-12-05',
        ];

        // Default: Newest to Oldest (only bookings on 2026-12-05)
        $newestResponse = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.bookings.index', $params));

        $newestResponse->assertOk();
        $newestResponse->assertDontSee('<html', false);
        $newestResponse->assertDontSee($otherDateBooking->booking_reference);
        $newestResponse->assertSeeInOrder(['PS-20261201-NEW2', 'PS-20261201-OLD1']);

        // Oldest to Newest
        $oldestResponse = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.bookings.index', array_merge($params, ['sort' => 'oldest'])));

        $oldestResponse->assertOk();
        $oldestResponse->assertSeeInOrder(['PS-20261201-OLD1', 'PS-20261201-NEW2']);

        // Filtering by created_at date does NOT match when session_date is different
        $createdDateResponse = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.bookings.index', ['date' => '2026-11-25']));

        $createdDateResponse->assertOk();
        $createdDateResponse->assertDontSee('PS-20261201-NEW2');
        $createdDateResponse->assertDontSee('PS-20261201-OLD1');
        $createdDateResponse->assertDontSee('PS-20261210-OTH3');
    }

    public function test_package_status_is_consistent_between_package_catalog_and_booking_management(): void
    {
        // Even if an existing DB row still has a legacy "(Archived)" suffix in `name` while Active:
        $package = Package::factory()->create([
            'name' => 'Vintage Studio Legacy (Archived)',
            'slug' => 'vintage-studio-legacy',
            'is_active' => true,
            'is_archived' => false,
        ]);

        $booking = Booking::factory()->create([
            'booking_reference' => 'PS-20261201-HIST',
            'package_id' => $package->id,
            'total_amount' => 5000,
        ]);

        // 1. Active: Package Catalog shows Active, Booking Management filter shows "Vintage Studio Legacy" (no "(Archived)")
        $this->actingAs($this->admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Vintage Studio Legacy')
            ->assertDontSee('Vintage Studio Legacy (Archived)')
            ->assertSee('Active');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('<option value="'.$package->id.'"', false)
            ->assertSee('>Vintage Studio Legacy</option>', false)
            ->assertDontSee('>Vintage Studio Legacy (Archived)</option>', false);

        // 2. Deactivate in Package Catalog -> Inactive on both pages
        $this->actingAs($this->admin)
            ->patch(route('admin.packages.toggle', $package))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Inactive');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('>Vintage Studio Legacy (Inactive)</option>', false);

        // 3. Archive in Package Catalog -> Archived on both pages
        $this->actingAs($this->admin)
            ->patch(route('admin.packages.archive', $package))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Archived');

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('>Vintage Studio Legacy (Archived)</option>', false);

        // 4. Restore in Package Catalog -> Active on both pages again
        $this->actingAs($this->admin)
            ->patch(route('admin.packages.restore', $package))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('>Vintage Studio Legacy</option>', false);

        // 5. Existing booking remains intact and package filtering still works
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'package_id' => $package->id,
            'total_amount' => 5000,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['package' => $package->id]))
            ->assertOk()
            ->assertSee('PS-20261201-HIST');
    }
}
