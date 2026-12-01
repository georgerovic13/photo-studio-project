<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * @param  array{amount:string|float|int, method:string, reference_no?:?string, payment_date:string, status?:string, notes?:?string}  $data
     */
    public function record(Booking $booking, User $admin, array $data): Payment
    {
        $amountCents = money_to_cents($data['amount']);

        if ($amountCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter a payment amount greater than zero.']);
        }

        if (in_array($booking->status, [\App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::Rejected], true)) {
            throw ValidationException::withMessages(['amount' => 'Payments cannot be recorded for a cancelled or rejected booking.']);
        }

        $payment = $booking->payments()->create([
            'amount' => cents_to_money($amountCents),
            'method' => $data['method'],
            'reference_no' => $data['reference_no'] ?? null,
            'payment_date' => $data['payment_date'],
            'status' => $data['status'] ?? PaymentStatus::Confirmed->value,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $admin->id,
        ]);

        return $payment->fresh(['booking.client']);
    }

    public function confirm(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages([
                'payment' => 'Only pending payments can be confirmed.',
            ]);
        }

        $payment->update(['status' => PaymentStatus::Confirmed]);

        return $payment->fresh();
    }

    public function reject(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages([
                'payment' => 'Only pending payments can be rejected.',
            ]);
        }

        $payment->update(['status' => PaymentStatus::Rejected]);

        return $payment->fresh();
    }

    public function refund(Payment $payment): Payment
    {
        if ($payment->status !== PaymentStatus::Confirmed) {
            throw ValidationException::withMessages([
                'payment' => 'Only confirmed payments can be refunded.',
            ]);
        }

        $payment->update(['status' => PaymentStatus::Refunded]);

        return $payment->fresh();
    }

    /**
     * @return array{paid:string, balance:string, status:string}
     */
    public function summary(Booking $booking): array
    {
        $paid = $booking->payments()->where('status', PaymentStatus::Confirmed->value)->sum('amount');
        $total = (float) $booking->total_amount;
        $balance = max(0, round($total - (float) $paid, 2));

        return [
            'paid' => cents_to_money(money_to_cents($paid)),
            'balance' => cents_to_money(money_to_cents($balance)),
            'status' => $paid <= 0 ? 'unpaid' : ((float) $paid >= $total ? 'paid' : 'partial'),
        ];
    }
}
