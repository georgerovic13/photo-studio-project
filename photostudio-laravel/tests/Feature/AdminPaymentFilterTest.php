<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_payments_page_renders_search_and_sort_without_payment_status_dropdown(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee('Search payment reference or booking...');
        $response->assertSee('id="paymentSortFilter"', false);
        $response->assertSee('Most Recent');
        $response->assertSee('Oldest');
        $response->assertSee('Total Confirmed Collections');
        $response->assertSee('Pending Verifications');
        $response->assertSee('Collected This Month');
        $response->assertDontSee('id="paymentStatusFilter"', false);
        $response->assertDontSee('All Payment Statuses');
        $response->assertDontSee('>Filter<', false);
    }

    public function test_all_payment_statuses_are_displayed_and_search_works_via_ajax(): void
    {
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
        $juan = User::factory()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);

        $mariaBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261127-JFL0',
            'client_id' => $maria->id,
            'total_amount' => 5000,
        ]);
        $juanBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261127-COMP',
            'client_id' => $juan->id,
            'total_amount' => 3500,
        ]);

        Payment::create([
            'booking_id' => $mariaBooking->id,
            'amount' => 2000,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-11-27',
            'reference_no' => 'REF-CONF-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $mariaBooking->id,
            'amount' => 1000,
            'method' => PaymentMethod::Bank,
            'payment_date' => '2026-11-28',
            'reference_no' => 'REF-PEND-02',
            'status' => PaymentStatus::Pending,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $mariaBooking->id,
            'amount' => 500,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-11-29',
            'reference_no' => 'REF-REJD-03',
            'status' => PaymentStatus::Rejected,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $juanBooking->id,
            'amount' => 3500,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-11-30',
            'reference_no' => 'REF-RFND-04',
            'status' => PaymentStatus::Refunded,
            'recorded_by' => $this->admin->id,
        ]);

        // All payment statuses appear without filtering
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('REF-CONF-01')
            ->assertSee('REF-PEND-02')
            ->assertSee('REF-REJD-03')
            ->assertSee('REF-RFND-04');

        // Search by payment reference
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'REF-RFND-04']))
            ->assertOk()
            ->assertDontSee('<html', false)
            ->assertSee('REF-RFND-04')
            ->assertDontSee('REF-CONF-01');

        // Search by booking reference or client full name
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'Maria Santos']))
            ->assertOk()
            ->assertSee('REF-CONF-01')
            ->assertSee('REF-PEND-02')
            ->assertSee('REF-REJD-03')
            ->assertDontSee('REF-RFND-04');

        // Empty state
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'DOES-NOT-EXIST']))
            ->assertOk()
            ->assertSee('No payments found.');
    }

    public function test_pending_verifications_card_sums_outstanding_balances_and_updates_on_confirm(): void
    {
        Booking::factory()->create(['total_amount' => 5000, 'status' => BookingStatus::Approved]);

        $pendingBooking = Booking::factory()->create(['total_amount' => 4000, 'status' => BookingStatus::Pending]);
        $pendingPayment = Payment::create([
            'booking_id' => $pendingBooking->id,
            'amount' => 1500,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-02',
            'status' => PaymentStatus::Pending,
            'recorded_by' => $this->admin->id,
        ]);

        Booking::factory()->create(['total_amount' => 7000, 'status' => BookingStatus::Cancelled]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Total Confirmed Collections',
                '₱0.00',
                'Pending Verifications',
                '₱9,000.00',
            ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.payments.confirm', $pendingPayment))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Total Confirmed Collections',
                '₱1,500.00',
                'Pending Verifications',
                '₱7,500.00',
            ]);
    }

    public function test_most_recent_and_oldest_payment_sorting_work_with_search_and_ajax(): void
    {
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
        $booking = Booking::factory()->create([
            'booking_reference' => 'PS-20261202-SORT',
            'client_id' => $maria->id,
            'total_amount' => 10000,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 1000,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-11-15',
            'reference_no' => 'PAY-SORT-OLDEST',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 2000,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-01',
            'reference_no' => 'PAY-SORT-MIDDLE',
            'status' => PaymentStatus::Pending,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 3000,
            'method' => PaymentMethod::Bank,
            'payment_date' => '2026-12-01',
            'reference_no' => 'PAY-SORT-NEWEST',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // Default (Most Recent) with search
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'Maria Santos']))
            ->assertOk()
            ->assertSeeInOrder(['PAY-SORT-NEWEST', 'PAY-SORT-MIDDLE', 'PAY-SORT-OLDEST']);

        // Oldest with search
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'Maria Santos', 'sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['PAY-SORT-OLDEST', 'PAY-SORT-MIDDLE', 'PAY-SORT-NEWEST']);
    }
}
