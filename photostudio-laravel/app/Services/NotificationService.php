<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingReminder;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public function __construct(private ClientNotificationService $clientNotifications) {}

    public function bookingApproved(Booking $booking): void
    {
        $this->createClientAlert(
            $booking,
            'booking_approved',
            'Booking approved',
            'Your booking '.$booking->booking_reference.' is approved for '.$booking->session_label.'.',
            'booking:'.$booking->id.':approved',
        );
    }

    public function bookingRejected(Booking $booking, ?string $reason = null): void
    {
        $message = 'Your booking request '.$booking->booking_reference.' was declined.';

        if (filled($reason)) {
            $message .= ' Reason: '.$reason;
        }

        $this->createClientAlert(
            $booking,
            'booking_rejected',
            'Booking request declined',
            $message,
            'booking:'.$booking->id.':rejected',
        );
    }

    public function bookingRescheduled(Booking $booking, string $previousSession, ?string $changeNote = null): void
    {
        $message = 'Your session was moved from '.$previousSession.' to '.$booking->session_label.'.';

        if (filled($changeNote)) {
            $message .= ' '.$changeNote;
        }

        $this->createClientAlert(
            $booking,
            'booking_rescheduled',
            'Session rescheduled',
            $message,
            'booking:'.$booking->id.':rescheduled:'.Str::uuid(),
        );
    }

    public function bookingCancelled(Booking $booking, ?string $reason = null): void
    {
        $message = 'Your booking '.$booking->booking_reference.' was cancelled.';

        if (filled($reason)) {
            $message .= ' Reason: '.$reason;
        }

        $this->createClientAlert(
            $booking,
            'booking_cancelled',
            'Booking cancelled',
            $message,
            'booking:'.$booking->id.':cancelled',
        );
    }

    public function sessionReminder(Booking $booking, BookingReminder $reminder): bool
    {
        $labels = [
            'one_day' => 'one day',
            'one_hour' => 'one hour',
            'five_minutes' => 'five minutes',
        ];
        $label = $labels[$reminder->reminder_type] ?? null;

        if ($label === null) {
            throw new \InvalidArgumentException('Unsupported booking reminder type.');
        }

        return $this->createClientAlert(
            $booking,
            'session_reminder',
            'Session reminder',
            'Your session '.$booking->booking_reference.' starts in '.$label.' ('.$booking->session_label.').',
            'booking-reminder:'.$reminder->id,
            $reminder,
        );
    }

    private function createClientAlert(
        Booking $booking,
        string $type,
        string $title,
        string $message,
        string $dedupeKey,
        ?BookingReminder $reminder = null,
    ): bool {
        try {
            $this->clientNotifications->create($booking, $type, $title, $message, $dedupeKey, $reminder);

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
