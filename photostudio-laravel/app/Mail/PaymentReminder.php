<?php

namespace App\Mail;

class PaymentReminder extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Balance reminder for your upcoming session · '.$this->booking->booking_reference;
    }

    public function headline(): string
    {
        return 'A gentle reminder about your balance';
    }

    public function intro(): string
    {
        return 'Your session is three days away and there is still a remaining balance on your booking. Please settle it with the studio before the session date.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Remaining balance' => peso($this->extra['balance'] ?? $this->booking->balance),
        ]);
    }
}
