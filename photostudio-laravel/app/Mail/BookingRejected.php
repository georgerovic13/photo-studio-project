<?php

namespace App\Mail;

class BookingRejected extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Update Regarding Your Photography Booking';
    }

    public function headline(): string
    {
        return 'We could not accommodate this session';
    }

    public function intro(): string
    {
        return 'Thank you for your patience while we reviewed the request. Unfortunately we cannot accommodate this session as requested. You are welcome to submit a new booking for another date.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Reason' => $this->extra['reason'] ?? 'Not provided',
        ]);
    }
}
