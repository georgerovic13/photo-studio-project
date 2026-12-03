<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingReminder;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public function __construct(
        private ClientNotificationService $clientNotifications,
        private ?TextBeeSmsService $sms = null,
    ) {}

    public function bookingApproved(Booking $booking): void
    {
        $this->createClientAlert(
            $booking,
            'booking_approved',
            'Booking approved',
            'Your booking '.$booking->booking_reference.' is approved for '.$booking->session_label.'.',
            'booking:'.$booking->id.':approved',
        );

        $this->sendClientSms(
            $booking,
            'Lumen Studio: Hi '.$this->clientFirstName($booking).', your booking '.$booking->booking_reference.' is APPROVED for '.$booking->session_label.'.',
            'approved',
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

        $smsText = 'Lumen Studio: Hi '.$this->clientFirstName($booking).', your booking '.$booking->booking_reference.' has been RESCHEDULED to '.$booking->session_label.'.';
        if (filled($changeNote)) {
            $smsText .= ' '.$changeNote;
        }
        $this->sendClientSms($booking, $smsText, 'rescheduled');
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

        $smsText = 'Lumen Studio: Hi '.$this->clientFirstName($booking).', your booking '.$booking->booking_reference.' has been CANCELLED.';
        if (filled($reason)) {
            $smsText .= ' Reason: '.$reason;
        }
        $this->sendClientSms($booking, $smsText, 'cancelled');
    }

    public function bookingCompleted(Booking $booking): void
    {
        $this->createClientAlert(
            $booking,
            'booking_completed',
            'Session completed',
            'Your session '.$booking->booking_reference.' has been marked as completed. Thank you for choosing Lumen Studio!',
            'booking:'.$booking->id.':completed',
        );

        $this->sendClientSms(
            $booking,
            'Lumen Studio: Hi '.$this->clientFirstName($booking).', your session '.$booking->booking_reference.' is now COMPLETED. Thank you for choosing Lumen Studio!',
            'completed',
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

    private function sendClientSms(Booking $booking, string $message, ?string $event = null): void
    {
        $booking->loadMissing('client');
        $sms = $this->sms ?? app(TextBeeSmsService::class);
        $sms->send($booking->client?->phone, $message, $booking, $event);
    }

    private function clientFirstName(Booking $booking): string
    {
        $booking->loadMissing('client');

        return $booking->client?->first_name ?: 'Client';
    }
}
