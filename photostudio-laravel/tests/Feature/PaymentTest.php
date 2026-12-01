<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\SettingSeeder::class);

        $this->admin = User::factory()->admin()->create();
        $this->booking = Booking::factory()->create([
            'total_amount' => 10000.00,
            'downpayment_required' => 3000.00,
        ]);
    }

    public function test_admin_can_record_payment(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'booking_id' => $this->booking->id,
            'amount' => 3000.00,
            'method' => PaymentMethod::GCash->value,
            'reference_no' => 'GCASH-123456',
            'payment_date' => now()->toDateString(),
            'notes' => 'Reservation downpayment',
        ]);

        $response->assertSessionHas('success');

        $payment = Payment::query()->where('booking_id', $this->booking->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('3000.00', $payment->amount);
        $this->assertEquals(PaymentStatus::Confirmed, $payment->status);

        // Check balance calculation
        $fresh = $this->booking->fresh();
        $this->assertEquals(3000.00, $fresh->confirmed_paid);
        $this->assertEquals(7000.00, $fresh->balance);
        $this->assertEquals('partial', $fresh->payment_state);
    }

    public function test_payment_cannot_exceed_remaining_balance(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'booking_id' => $this->booking->id,
            'amount' => 12000.00, // Exceeds 10,000 total
            'method' => PaymentMethod::Cash->value,
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('amount');
    }

    public function test_full_payment_marks_payment_state_as_paid(): void
    {
        // First payment: 3000
        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'booking_id' => $this->booking->id,
            'amount' => 3000.00,
            'method' => PaymentMethod::Bank->value,
            'payment_date' => now()->toDateString(),
        ]);

        // Second payment: 7000
        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'booking_id' => $this->booking->id,
            'amount' => 7000.00,
            'method' => PaymentMethod::Cash->value,
            'payment_date' => now()->toDateString(),
        ]);

        $fresh = $this->booking->fresh();
        $this->assertEquals(10000.00, $fresh->confirmed_paid);
        $this->assertEquals(0.00, $fresh->balance);
        $this->assertEquals('paid', $fresh->payment_state);
    }
}
