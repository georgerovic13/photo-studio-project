<?php

namespace App\Mail;

class BookingCancelled extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Important Update Regarding Your Photography Booking';
    }

    public function headline(): string
    {
        return 'This booking is cancelled';
    }

    public function intro(): string
    {
        return 'This booking has been cancelled and the slot is now released. If this was unexpected, contact the studio and we will help you rebook.';
    }

    protected function details(): array
    {
        $details = parent::details();

        if (filled($this->extra['reason'] ?? null)) {
            $details['Reason'] = $this->extra['reason'];
        }

        return $details;
    }
}
