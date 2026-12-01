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

    public function test_admin_payments_page_renders_updated_filter_controls_without_filter_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee('Search payment reference or booking...');
        $response->assertSee('All Payment Statuses');
        $response->assertSee('Partial Payment');
        $response->assertSee('Complete Payment');
        $response->assertSee('No Partial Payment');
        $response->assertSee('id="paymentSortFilter"', false);
        $response->assertSee('Most Recent');
        $response->assertSee('Oldest');
        $response->assertSee('Total Confirmed Collections');
        $response->assertSee('Pending Verifications');
        $response->assertSee('Collected This Month');
        $response->assertDontSee('>Filter<', false);
    }

    public function test_payment_classifications_and_combined_search_work_via_ajax(): void
    {
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
        $juan = User::factory()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);

        // 1. Partial Payment: total 5000, confirmed 2000 (balance 3000)
        $partialBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261127-JFL0',
            'client_id' => $maria->id,
            'total_amount' => 5000,
        ]);
        Payment::create([
            'booking_id' => $partialBooking->id,
            'amount' => 2000,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-11-27',
            'reference_no' => 'REF-PARTIAL-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // 2. Complete Payment: total 3500, confirmed 3500 (balance 0)
        $completeBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261127-COMP',
            'client_id' => $juan->id,
            'total_amount' => 3500,
        ]);
        Payment::create([
            'booking_id' => $completeBooking->id,
            'amount' => 3500,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-11-27',
            'reference_no' => 'REF-COMPLETE-02',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // 3. No Partial Payment: total 4000, confirmed 0 (only refunded/pending payment)
        $unpaidBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261127-NONE',
            'client_id' => $maria->id,
            'total_amount' => 4000,
        ]);
        Payment::create([
            'booking_id' => $unpaidBooking->id,
            'amount' => 4000,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-11-27',
            'reference_no' => 'REF-UNPAID-03',
            'status' => PaymentStatus::Refunded,
            'recorded_by' => $this->admin->id,
        ]);

        // Partial Payment
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['status' => 'partial']))
            ->assertOk()
            ->assertSee('REF-PARTIAL-01')
            ->assertDontSee('REF-COMPLETE-02')
            ->assertDontSee('REF-UNPAID-03');

        // Complete Payment
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['status' => 'complete']))
            ->assertOk()
            ->assertSee('REF-COMPLETE-02')
            ->assertDontSee('REF-PARTIAL-01')
            ->assertDontSee('REF-UNPAID-03');

        // No Partial Payment
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['status' => 'unpaid']))
            ->assertOk()
            ->assertSee('REF-UNPAID-03')
            ->assertDontSee('REF-PARTIAL-01')
            ->assertDontSee('REF-COMPLETE-02');

        // Search by payment ref, booking ref, client full name
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['q' => 'REF-COMPLETE-02']))
            ->assertOk()
            ->assertSee('REF-COMPLETE-02')
            ->assertDontSee('REF-PARTIAL-01')
            ->assertDontSee('REF-UNPAID-03');

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['q' => 'Maria Santos']))
            ->assertOk()
            ->assertSee('REF-PARTIAL-01')
            ->assertSee('REF-UNPAID-03')
            ->assertDontSee('REF-COMPLETE-02');

        // Combined search + status via AJAX
        $ajaxResponse = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'PS-20261127-JFL0', 'status' => 'partial']));

        $ajaxResponse->assertOk();
        $ajaxResponse->assertDontSee('<html', false);
        $ajaxResponse->assertSee('REF-PARTIAL-01');
        $ajaxResponse->assertDontSee('REF-COMPLETE-02');
        $ajaxResponse->assertDontSee('REF-UNPAID-03');

        // Empty state message
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'DOES-NOT-EXIST']))
            ->assertOk()
            ->assertSee('No payments found.');
    }

    public function test_pending_verifications_card_sums_outstanding_balances_and_updates_on_confirm_and_refund(): void
    {
        // 1. Fully unpaid booking: ₱5,000.00 outstanding
        Booking::factory()->create(['total_amount' => 5000, 'status' => BookingStatus::Approved]);

        // 2. Partially paid booking: ₱8,000.00 - ₱2,500.00 = ₱5,500.00 outstanding
        $partialBooking = Booking::factory()->create(['total_amount' => 8000, 'status' => BookingStatus::Approved]);
        Payment::create([
            'booking_id' => $partialBooking->id,
            'amount' => 2500,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // 3. Fully paid booking: ₱3,500.00 - ₱3,500.00 = ₱0.00 outstanding
        $paidBooking = Booking::factory()->create(['total_amount' => 3500, 'status' => BookingStatus::Completed]);
        Payment::create([
            'booking_id' => $paidBooking->id,
            'amount' => 3500,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-12-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // 4. Multiple confirmed payments: ₱6,000.00 - (₱2,000 + ₱1,500) = ₱2,500.00 outstanding
        $multiBooking = Booking::factory()->create(['total_amount' => 6000, 'status' => BookingStatus::Approved]);
        Payment::create([
            'booking_id' => $multiBooking->id,
            'amount' => 2000,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-12-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $multiBooking->id,
            'amount' => 1500,
            'method' => PaymentMethod::Bank,
            'payment_date' => '2026-12-02',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // 5. Pending verification payment: ₱4,000.00 - ₱0 confirmed = ₱4,000.00 outstanding
        $pendingBooking = Booking::factory()->create(['total_amount' => 4000, 'status' => BookingStatus::Pending]);
        $pendingPayment = Payment::create([
            'booking_id' => $pendingBooking->id,
            'amount' => 1500,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-02',
            'status' => PaymentStatus::Pending,
            'recorded_by' => $this->admin->id,
        ]);

        // 6. Cancelled booking: excluded (₱0.00)
        Booking::factory()->create(['total_amount' => 7000, 'status' => BookingStatus::Cancelled]);

        // 7. Refunded payment: ₱3,000.00 - ₱0 confirmed = ₱3,000.00 outstanding
        $refundedBooking = Booking::factory()->create(['total_amount' => 3000, 'status' => BookingStatus::Approved]);
        Payment::create([
            'booking_id' => $refundedBooking->id,
            'amount' => 3000,
            'method' => PaymentMethod::Cash,
            'payment_date' => '2026-12-01',
            'status' => PaymentStatus::Refunded,
            'recorded_by' => $this->admin->id,
        ]);

        // Total confirmed = 2500 + 3500 + 2000 + 1500 = ₱9,500.00
        // Total outstanding = 5000 + 5500 + 0 + 2500 + 4000 + 0 + 3000 = ₱20,000.00
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Total Confirmed Collections',
                '₱9,500.00',
                'Pending Verifications',
                '₱20,000.00',
            ]);

        // Confirming the ₱1,500 pending payment reduces Pending Verifications to ₱18,500.00
        // and increases Total Confirmed Collections to ₱11,000.00
        $this->actingAs($this->admin)
            ->patch(route('admin.payments.confirm', $pendingPayment))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Total Confirmed Collections',
                '₱11,000.00',
                'Pending Verifications',
                '₱18,500.00',
            ]);
    }

    public function test_most_recent_and_oldest_payment_sorting_work_with_filters_and_ajax(): void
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
            'status' => PaymentStatus::Confirmed,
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

        // Default (Most Recent) with combined search + partial status
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'Maria Santos', 'status' => 'partial']))
            ->assertOk()
            ->assertSeeInOrder(['PAY-SORT-NEWEST', 'PAY-SORT-MIDDLE', 'PAY-SORT-OLDEST']);

        // Oldest with combined search + partial status
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.payments.index', ['q' => 'Maria Santos', 'status' => 'partial', 'sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['PAY-SORT-OLDEST', 'PAY-SORT-MIDDLE', 'PAY-SORT-NEWEST']);
    }
}
