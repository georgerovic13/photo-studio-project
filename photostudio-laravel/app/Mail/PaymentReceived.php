<?php

namespace App\Mail;

class PaymentReceived extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Payment received · '.$this->booking->booking_reference;
    }

    public function headline(): string
    {
        return 'We recorded your payment';
    }

    public function intro(): string
    {
        return 'Thank you! This payment has been recorded on your booking. Your updated balance is shown below.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Amount received' => peso($this->extra['amount'] ?? 0),
            'Payment method' => $this->extra['method'] ?? '',
            'Payment date' => $this->extra['payment_date'] ?? '',
            'Remaining balance' => peso($this->extra['balance'] ?? 0),
        ]);
    }
}
