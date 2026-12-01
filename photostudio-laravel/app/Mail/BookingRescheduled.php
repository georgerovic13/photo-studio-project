<?php

namespace App\Mail;

class BookingRescheduled extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Your Photography Session Has Been Rescheduled';
    }

    public function headline(): string
    {
        return 'Your session has a new schedule';
    }

    public function intro(): string
    {
        return 'The studio moved your session to a new date or time. Here is the updated schedule we have on file.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), array_filter([
            'Previous session' => $this->extra['previous_session'] ?? null,
            'Update message' => $this->extra['change_note'] ?? null,
        ]));
    }
}
