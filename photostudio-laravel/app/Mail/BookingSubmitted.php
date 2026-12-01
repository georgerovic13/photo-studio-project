<?php

namespace App\Mail;

class BookingSubmitted extends BookingMailable
{
    public function subjectLine(): string
    {
        return ($this->audience === 'admin' ? 'New booking request' : 'We received your booking request')
            .' · '.$this->booking->booking_reference;
    }

    public function headline(): string
    {
        return $this->audience === 'admin' ? 'A new booking request needs review' : 'Your booking request is in';
    }

    public function intro(): string
    {
        return $this->audience === 'admin'
            ? 'A client submitted a new booking request. Review the requested slot and approve or reject it from the booking queue.'
            : 'Thank you for choosing Lumen Studio. Our team reviews every request and will confirm your slot within one business day.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Status' => 'Pending review',
            'Requested by' => $this->booking->client?->name ?? '',
        ]);
    }
}
