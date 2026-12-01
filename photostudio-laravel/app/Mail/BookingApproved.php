<?php

namespace App\Mail;

class BookingApproved extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Your Photography Booking Has Been Confirmed!';
    }

    public function headline(): string
    {
        return 'Your session is confirmed';
    }

    public function intro(): string
    {
        return 'Great news — your session is officially on the calendar. Please review the details below and settle the downpayment to secure the slot.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Downpayment due' => peso($this->booking->downpayment_required),
        ]);
    }
}
