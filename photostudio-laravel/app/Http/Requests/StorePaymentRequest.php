<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('status')) {
            $this->merge(['status' => PaymentStatus::Confirmed->value]);
        }
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in([PaymentStatus::Pending->value, PaymentStatus::Confirmed->value])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $booking = Booking::query()->find($this->input('booking_id'));

            if (! $booking) {
                return;
            }

            if (in_array($booking->status, [\App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::Rejected], true)) {
                $validator->errors()->add('booking_id', 'Payments cannot be recorded for a cancelled or rejected booking.');
            }

            $paidCents = money_to_cents(
                $booking->payments()->where('status', PaymentStatus::Confirmed->value)->sum('amount')
            );
            $newCents = $paidCents + money_to_cents($this->input('amount'));

            if ($newCents > money_to_cents($booking->total_amount)) {
                $validator->errors()->add('amount', 'This payment exceeds the remaining balance of '.peso($booking->balance).'. Reduce the amount to continue.');
            }
        });
    }
}
