<?php

namespace App\Mail;

class SessionReminder extends BookingMailable
{
    public function subjectLine(): string
    {
        $phrase = match ($this->extra['reminder_type'] ?? '') {
            'one_day' => 'tomorrow',
            'one_hour' => 'in one hour',
            'five_minutes' => 'in five minutes',
            default => 'soon',
        };

        return 'Your photo session is '.$phrase.' · '.$this->booking->booking_reference;
    }

    public function headline(): string
    {
        return match ($this->extra['reminder_type'] ?? '') {
            'one_day' => 'Your session is tomorrow',
            'one_hour' => 'Your session starts in one hour',
            'five_minutes' => 'Your session starts in five minutes',
            default => 'Your session is coming up',
        };
    }

    public function intro(): string
    {
        return 'This is a friendly reminder about your upcoming Lumen Studio session. Please review the booking details below.';
    }

    protected function details(): array
    {
        $details = parent::details();
        unset($details['reminder_type'], $details['balance']);

        return array_merge($details, array_filter([
            'Reminder' => $this->headline(),
            'Balance remaining' => isset($this->extra['balance']) ? peso($this->extra['balance']) : null,
        ]));
    }
}
