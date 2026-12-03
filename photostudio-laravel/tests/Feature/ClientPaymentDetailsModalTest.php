<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPaymentDetailsModalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    private User $otherClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->admin = User::factory()->admin()->create(['first_name' => 'Studio', 'last_name' => 'Admin']);
        $this->client = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Santos']);
        $this->otherClient = User::factory()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
    }

    public function test_booking_show_page_renders_open_payment_details_modal_trigger(): void
    {
        $booking = Booking::factory()->create([
            'client_id' => $this->client->id,
            'total_amount' => 8450,
            'downpayment_required' => 2535,
        ]);

        $response = $this->actingAs($this->client)->get(route('client.bookings.show', $booking));

        $response->assertOk();
        $response->assertSee('id="openPaymentDetailsBtn"', false);
        $response->assertSee('id="paymentDetailsModal"', false);
        $response->assertSee('id="printReceiptBtn"', false);
        $response->assertSee('Print Receipt');
        $response->assertSee('size: 100mm 220mm;', false);
        $response->assertSee('margin: 5mm;', false);
        $response->assertSee(route('client.payments.show', $booking));

        // Standalone payment page also includes the 100mm receipt print layout
        $paymentPageResponse = $this->actingAs($this->client)->get(route('client.payments.show', $booking));
        $paymentPageResponse->assertOk();
        $paymentPageResponse->assertSee('size: 100mm 220mm;', false);
        $paymentPageResponse->assertSee('class="receipt-print-sheet"', false);
        $paymentPageResponse->assertSee('PAYMENT RECEIPT');
    }

    public function test_unpaid_booking_with_no_transactions_renders_empty_state_and_instructions(): void
    {
        $package = Package::factory()->create(['name' => 'Essential Portrait Session']);
        $booking = Booking::factory()->create([
            'booking_reference' => 'PS-20261205-UNPD',
            'client_id' => $this->client->id,
            'package_id' => $package->id,
            'total_amount' => 8450,
            'downpayment_required' => 2535,
        ]);

        $response = $this->actingAs($this->client)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking));

        $response->assertOk();
        $response->assertDontSee('<html', false);
        $response->assertSee('PS-20261205-UNPD');
        $response->assertSee('Maria Santos');
        $response->assertSee('Essential Portrait Session');
        $response->assertSee('Unpaid');
        $response->assertSee('₱8,450.00');
        $response->assertSee('₱2,535.00');
        $response->assertSee('₱0.00');
        $response->assertSee('0%');
        $response->assertSee('No payment transactions have been recorded for this booking yet.');
        $response->assertSee('Payments are recorded by the studio after you complete your payment in person or through bank transfer.');
    }

    public function test_partially_paid_and_pending_payments_calculate_verified_totals_only(): void
    {
        $booking = Booking::factory()->create([
            'client_id' => $this->client->id,
            'total_amount' => 10000,
            'downpayment_required' => 3000,
        ]);

        // Confirmed payment: ₱3,000
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 3000,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-01',
            'reference_no' => 'GCASH-1001',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        // Pending payment: ₱2,000 (must NOT reduce balance)
        $pendingPayment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => 2000,
            'method' => PaymentMethod::Bank,
            'payment_date' => '2026-12-02',
            'reference_no' => 'BANK-2002',
            'status' => PaymentStatus::Pending,
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->client)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking));

        $response->assertOk();
        $response->assertSee('Partially paid');
        $response->assertSee('₱3,000.00');
        $response->assertSee('₱7,000.00');
        $response->assertSee('30%');
        $response->assertSee('GCASH-1001');
        $response->assertSee('BANK-2002');
        $response->assertSee('Studio Admin');

        // Admin verifies the pending payment -> total paid becomes ₱5,000, balance ₱5,000, progress 50%
        $this->actingAs($this->admin)
            ->patch(route('admin.payments.confirm', $pendingPayment))
            ->assertRedirect();

        $updatedResponse = $this->actingAs($this->client)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking));

        $updatedResponse->assertOk();
        $updatedResponse->assertSee('₱5,000.00');
        $updatedResponse->assertSee('50%');
    }

    public function test_admin_records_and_refunds_payment_updates_client_modal_and_caps_fully_paid(): void
    {
        $booking = Booking::factory()->create([
            'client_id' => $this->client->id,
            'booking_type' => BookingType::Custom,
            'custom_quote_amount' => 1500,
            'total_amount' => 5000,
            'downpayment_required' => 1500,
            'status' => BookingStatus::Approved,
        ]);

        // Admin records full payment (₱5,000)
        $this->actingAs($this->admin)
            ->post(route('admin.payments.store'), [
                'booking_id' => $booking->id,
                'amount' => 5000,
                'method' => 'cash',
                'payment_date' => now()->toDateString(),
                'reference_no' => 'CASH-FULL-01',
            ])
            ->assertRedirect();

        $paidResponse = $this->actingAs($this->client)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking));

        $paidResponse->assertOk();
        $paidResponse->assertSee('Paid');
        $paidResponse->assertSee('100%');
        $paidResponse->assertSee('₱0.00');
        $paidResponse->assertSee('CASH-FULL-01');

        // Admin refunds the payment -> reverts to Unpaid with ₱5,000.00 balance
        $payment = Payment::query()->where('reference_no', 'CASH-FULL-01')->firstOrFail();
        $this->actingAs($this->admin)
            ->patch(route('admin.payments.refund', $payment))
            ->assertRedirect();

        $refundedResponse = $this->actingAs($this->client)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking));

        $refundedResponse->assertOk();
        $refundedResponse->assertSee('Unpaid');
        $refundedResponse->assertSee('0%');
        $refundedResponse->assertSee('₱5,000.00');
    }

    public function test_client_cannot_access_another_clients_booking_payment_details(): void
    {
        $booking = Booking::factory()->create([
            'client_id' => $this->client->id,
            'total_amount' => 4000,
        ]);

        $this->actingAs($this->otherClient)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking))
            ->assertForbidden();
    }

    public function test_receipt_print_template_renders_for_multiple_payments_and_long_names(): void
    {
        $longClient = User::factory()->create([
            'first_name' => 'Maria Christina Alessandra',
            'last_name' => 'Villanueva-Delos Santos',
        ]);
        $longPackage = Package::factory()->create([
            'name' => 'Intimate Wedding & Civil Rite Full-Day Studio Coverage',
        ]);
        $booking = Booking::factory()->create([
            'booking_reference' => 'PS-20261205-LONG',
            'client_id' => $longClient->id,
            'package_id' => $longPackage->id,
            'booking_type' => BookingType::Custom,
            'custom_quote_amount' => 2500,
            'total_amount' => 17500,
            'downpayment_required' => 5250,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 5250,
            'method' => PaymentMethod::GCash,
            'payment_date' => '2026-12-01',
            'reference_no' => 'GCASH-MULTI-01',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => 5000,
            'method' => PaymentMethod::Bank,
            'payment_date' => '2026-12-02',
            'reference_no' => 'BPI-MULTI-02',
            'status' => PaymentStatus::Confirmed,
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($longClient)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('client.payments.show', $booking));

        $response->assertOk();
        $response->assertSee('id="paymentReceiptTemplate"', false);
        $response->assertSee('class="receipt-print-sheet"', false);
        $response->assertSee('Lumen Studio');
        $response->assertSee('Photography Studio');
        $response->assertSee('PAYMENT RECEIPT');
        $response->assertSee('PS-20261205-LONG');
        $response->assertSee('Maria Christina Alessandra Villanueva-Delos Santos');
        $response->assertSee('Intimate Wedding &amp; Civil Rite Full-Day Studio Coverage', false);
        $response->assertSee('₱17,500.00');
        $response->assertSee('₱10,250.00');
        $response->assertSee('₱7,250.00');
        $response->assertSee('GCASH-MULTI-01');
        $response->assertSee('BPI-MULTI-02');
    }
}
