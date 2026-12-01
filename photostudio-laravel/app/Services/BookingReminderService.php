<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingReminder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class BookingReminderService
{
    private const REMINDER_OFFSETS = [
        'one_day' => ['unit' => 'day', 'value' => 1],
        'one_hour' => ['unit' => 'hour', 'value' => 1],
        'five_minutes' => ['unit' => 'minute', 'value' => 5],
    ];

    private const DUE_GRACE_SECONDS = 90;

    public function __construct(private NotificationService $notifications) {}

    public function runDue(): int
    {
        $now = Carbon::now(config('app.timezone'));

        Booking::query()
            ->where('status', BookingStatus::Approved->value)
            ->whereDate('session_date', '>=', $now->toDateString())
            ->with('client')
            ->chunkById(100, function (Collection $bookings) use ($now) {
                foreach ($bookings as $booking) {
                    $this->syncBooking($booking, $now);
                }
            });

        $this->cancelInactiveBookings();
        $this->recoverInterruptedReminders($now);
        $this->markExpiredRemindersMissed($now);

        $dueIds = BookingReminder::query()
            ->where('status', 'pending')
            ->whereBetween('scheduled_notification_at', [
                $now->copy()->subSeconds(self::DUE_GRACE_SECONDS),
                $now,
            ])
            ->orderBy('scheduled_notification_at')
            ->pluck('id');

        $processed = 0;

        foreach ($dueIds as $id) {
            if ($this->processReminder((int) $id, $now)) {
                $processed++;
            }
        }

        return $processed;
    }

    public function syncBooking(Booking $booking, ?Carbon $now = null): void
    {
        $now ??= Carbon::now(config('app.timezone'));
        $booking = Booking::query()->with('client')->find($booking->id);

        if (! $booking || $booking->status !== BookingStatus::Approved) {
            if ($booking) {
                $this->cancelForBooking($booking);
            }

            return;
        }

        $sessionStartsAt = $booking->sessionStartsAt();
        $this->cancelStaleSchedules($booking, $sessionStartsAt);

        foreach (self::REMINDER_OFFSETS as $type => $offset) {
            $scheduledAt = $sessionStartsAt->copy()->sub($offset['unit'], $offset['value']);
            $initialStatus = $scheduledAt->lt($now->copy()->subSeconds(self::DUE_GRACE_SECONDS))
                ? 'missed'
                : 'pending';

            BookingReminder::query()->firstOrCreate(
                [
                    'booking_id' => $booking->id,
                    'reminder_type' => $type,
                    'session_starts_at' => $sessionStartsAt,
                ],
                [
                    'scheduled_notification_at' => $scheduledAt,
                    'status' => $initialStatus,
                ],
            );
        }
    }

    public function cancelForBooking(Booking $booking): void
    {
        $reminders = BookingReminder::query()
            ->where('booking_id', $booking->id)
            ->whereIn('status', ['pending', 'sending', 'queued', 'failed'])
            ->with('clientNotification')
            ->get();

        foreach ($reminders as $reminder) {
            $this->cancelReminder($reminder, 'Reminder cancelled because the booking is no longer approved.');
        }
    }

    private function cancelInactiveBookings(): void
    {
        $reminders = BookingReminder::query()
            ->whereIn('status', ['pending', 'sending', 'queued', 'failed'])
            ->whereHas('booking', fn ($query) => $query->where('status', '!=', BookingStatus::Approved->value))
            ->with('clientNotification')
            ->get();

        foreach ($reminders as $reminder) {
            $this->cancelReminder($reminder, 'Reminder cancelled because the booking is no longer approved.');
        }
    }

    private function cancelStaleSchedules(Booking $booking, Carbon $sessionStartsAt): void
    {
        $reminders = BookingReminder::query()
            ->where('booking_id', $booking->id)
            ->where('session_starts_at', '!=', $sessionStartsAt)
            ->whereIn('status', ['pending', 'sending', 'queued', 'failed'])
            ->with('clientNotification')
            ->get();

        foreach ($reminders as $reminder) {
            $this->cancelReminder($reminder, 'Reminder cancelled because the session was rescheduled.');
        }
    }

    private function cancelReminder(BookingReminder $reminder, string $reason): void
    {
        $reminder->update([
            'status' => 'cancelled',
            'error_message' => $reason,
        ]);

        $reminder->clientNotification?->update([
            'title' => 'Session reminder cancelled',
            'message' => $reason,
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    private function recoverInterruptedReminders(Carbon $now): void
    {
        $reminders = BookingReminder::query()
            ->whereIn('status', ['sending', 'queued'])
            ->where('updated_at', '<', $now->copy()->subMinutes(5))
            ->with('clientNotification')
            ->get();

        foreach ($reminders as $reminder) {
            $sent = $reminder->clientNotification !== null;

            $reminder->update([
                'status' => $sent ? 'sent' : 'pending',
                'sent_at' => $sent ? $reminder->clientNotification->created_at : null,
                'error_message' => null,
            ]);
        }
    }

    private function markExpiredRemindersMissed(Carbon $now): void
    {
        BookingReminder::query()
            ->where('status', 'pending')
            ->where('scheduled_notification_at', '<', $now->copy()->subSeconds(self::DUE_GRACE_SECONDS))
            ->update([
                'status' => 'missed',
                'error_message' => 'The scheduled reminder window passed before the scheduler processed it.',
                'updated_at' => $now,
            ]);
    }

    private function processReminder(int $id, Carbon $now): bool
    {
        /** @var array{0: Booking, 1: BookingReminder}|null $state */
        $state = DB::transaction(function () use ($id, $now): ?array {
            $reminder = BookingReminder::query()->lockForUpdate()->find($id);

            if (! $reminder || $reminder->status !== 'pending') {
                return null;
            }

            $booking = Booking::query()->whereKey($reminder->booking_id)->lockForUpdate()->first();

            if (! $booking
                || $booking->status !== BookingStatus::Approved
                || ! $booking->sessionStartsAt()->equalTo($reminder->session_starts_at)
                || $now->greaterThanOrEqualTo($reminder->session_starts_at)) {
                $reminder->update([
                    'status' => 'cancelled',
                    'error_message' => 'Reminder cancelled because the booking schedule is no longer current.',
                ]);

                return null;
            }

            $reminder->update(['status' => 'sending', 'error_message' => null]);

            return [
                $booking->loadMissing(['client', 'package']),
                $reminder,
            ];
        });

        if ($state === null) {
            return false;
        }

        [$booking, $reminder] = $state;

        try {
            $sent = $this->notifications->sessionReminder($booking, $reminder);
            $reminder->update([
                'status' => $sent ? 'sent' : 'failed',
                'sent_at' => $sent ? $now : null,
                'error_message' => $sent ? null : 'The in-app reminder could not be saved.',
            ]);

            return $sent;
        } catch (Throwable $exception) {
            report($exception);

            if ($reminder->fresh()->status === 'sending') {
                $reminder->update([
                    'status' => 'failed',
                    'error_message' => 'The in-app reminder could not be saved.',
                ]);
            }

            return false;
        }
    }
}
