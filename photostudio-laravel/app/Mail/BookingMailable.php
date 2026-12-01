<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Mail\Mailable;

abstract class BookingMailable extends Mailable
{
    public function __construct(
        public Booking $booking,
        public ?string $recipientName = null,
        public array $extra = [],
        public string $audience = 'client',
    ) {}

    abstract public function subjectLine(): string;

    abstract public function headline(): string;

    abstract public function intro(): string;

    public function build()
    {
        $isAdmin = $this->audience === 'admin';

        return $this->subject($this->subjectLine())
            ->view('emails.notification')
            ->with([
                'booking' => $this->booking,
                'recipientName' => $this->recipientName ?? ($isAdmin ? 'Studio team' : $this->booking->client?->name ?? 'there'),
                'headline' => $this->headline(),
                'intro' => $this->intro(),
                'details' => $this->details(),
                'ctaUrl' => $isAdmin
                    ? route('admin.bookings.show', $this->booking)
                    : route('client.bookings.show', $this->booking),
                'ctaLabel' => $isAdmin ? 'Open in admin' : 'View booking',
                'studioEmail' => \App\Models\StudioSetting::get('studio_email'),
                'studioPhone' => \App\Models\StudioSetting::get('studio_phone'),
            ]);
    }

    /**
     * @return array<string, string>
     */
    protected function details(): array
    {
        return array_merge(array_filter([
            'Reference' => $this->booking->booking_reference,
            'Session' => $this->booking->session_label,
            'Package' => $this->booking->package?->name ?? 'Build your own',
            'Total' => peso($this->booking->total_amount),
        ], fn ($value) => filled($value)), $this->extra);
    }
}
