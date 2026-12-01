<?php

namespace App\Mail;

class UpcomingSession extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Your session is in 2 days · '.$this->booking->booking_reference;
    }

    public function headline(): string
    {
        return 'Your session is almost here';
    }

    public function intro(): string
    {
        return 'Your photo session is coming up in two days. Here is everything we have on file. Arrive ten minutes early so you have time to settle in.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Balance due' => peso($this->extra['balance'] ?? $this->booking->balance),
        ]);
    }
}
