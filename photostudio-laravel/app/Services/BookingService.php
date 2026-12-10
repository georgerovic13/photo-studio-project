<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\StudioSetting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private PricingService $pricing,
        private ScheduleService $schedule,
        private NotificationService $notifications,
        private BookingReminderService $reminders,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $client, array $data): Booking
    {
        $type = BookingType::from($data['booking_type']);
        $package = filled($data['package_id'] ?? null) ? Package::find($data['package_id']) : null;
        $quote = $this->pricing->quote($type, $package, $data['services'] ?? []);

        $date = Carbon::parse($data['session_date'])->startOfDay();
        $startTime = $this->normaliseTime($data['start_time']);
        $booking = DB::transaction(function () use ($client, $data, $type, $package, $quote, $date, $startTime) {
            $this->schedule->lockBookingSchedule();
            $this->schedule->assertAvailable($date, $startTime, $quote['duration_minutes']);

            $booking = Booking::create([
                'booking_reference' => $this->generateReference(),
                'client_id' => $client->id,
                'package_id' => $package?->id,
                'booking_type' => $type,
                'session_date' => $date->toDateString(),
                'start_time' => $startTime,
                'end_time' => $this->schedule->endTime($startTime, $quote['duration_minutes']),
                'duration_minutes' => $quote['duration_minutes'],
                'subtotal' => $quote['subtotal'],
                'custom_quote_amount' => '0.00',
                'discount_amount' => '0.00',
                'total_amount' => $quote['total_amount'],
                'downpayment_required' => $this->pricing->downpayment($quote['total_amount']),
                'status' => BookingStatus::Pending,
                'preferences' => $this->cleanPreferences($data['preferences'] ?? []),
                'special_requests' => $data['special_requests'] ?? null,
            ]);

            foreach ($quote['line_items'] as $line) {
                $booking->lineItems()->create($line);
            }

            return $booking;
        }, attempts: 5);

        return $booking->fresh(['lineItems.service', 'package', 'client']);
    }

    public function approve(Booking $booking, User $admin): Booking
    {
        try {
            $booking = DB::transaction(function () use ($booking, $admin) {
                $this->schedule->lockBookingSchedule();

                /** @var Booking $locked */
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if (! in_array($locked->status, [BookingStatus::Pending], true)) {
                    throw ValidationException::withMessages([
                        'booking' => 'Only pending bookings can be approved. This booking is '.strtolower($locked->status->label()).'.',
                    ]);
                }

                if (! $locked->client) {
                    throw ValidationException::withMessages([
                        'booking' => 'Booking is missing valid customer information.',
                    ]);
                }

                if ($locked->booking_type !== BookingType::BuildYourOwn && ! $locked->package) {
                    throw ValidationException::withMessages([
                        'booking' => 'Booking is missing valid package details.',
                    ]);
                }

                $this->schedule->assertAvailable(
                    $locked->session_date,
                    $locked->start_time,
                    $locked->duration_minutes,
                    $locked->id,
                    enforceLeadTime: false,
                );

                $locked->update([
                    'status' => BookingStatus::Approved,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ]);

                return $locked;
            }, attempts: 5);
        } catch (QueryException $exception) {
            if ($this->isExclusionViolation($exception)) {
                throw ValidationException::withMessages([
                    'booking' => 'That slot was just taken by another approved session. Choose another time before approving.',
                ]);
            }

            throw $exception;
        }

        $this->safeNotify(fn () => $this->notifications->bookingApproved($booking));
        $this->safeNotify(fn () => $this->reminders->syncBooking($booking));

        return $booking->fresh();
    }

    public function reject(Booking $booking, User $admin, ?string $reason = null): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Pending, BookingStatus::Quoted]);

        $booking->update([
            'status' => BookingStatus::Rejected,
            'admin_notes' => filled($reason)
                ? $this->appendNote($booking->admin_notes, 'Rejected: '.$reason)
                : $booking->admin_notes,
        ]);

        $this->safeNotify(fn () => $this->notifications->bookingRejected($booking, $reason));
        $this->safeNotify(fn () => $this->reminders->cancelForBooking($booking));

        return $booking->fresh();
    }

    public function reschedule(
        Booking $booking,
        User $admin,
        string $date,
        string $startTime,
        ?string $changeNote = null,
    ): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Pending, BookingStatus::Quoted, BookingStatus::Approved]);

        $newDate = Carbon::parse($date)->startOfDay();
        $startTime = $this->normaliseTime($startTime);
        $previousSession = null;

        try {
            DB::transaction(function () use ($booking, $newDate, $startTime, &$previousSession) {
                $this->schedule->lockBookingSchedule();

                /** @var Booking $locked */
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                $this->schedule->assertAvailable($newDate, $startTime, $locked->duration_minutes, $locked->id);

                if (Carbon::parse($locked->session_date)->toDateString() === $newDate->toDateString()
                    && $this->normaliseTime($locked->start_time) === $startTime) {
                    return;
                }

                $previousSession = $locked->session_label;

                $locked->update([
                    'session_date' => $newDate->toDateString(),
                    'start_time' => $startTime,
                    'end_time' => $this->schedule->endTime($startTime, $locked->duration_minutes),
                    'status' => $locked->status === BookingStatus::Approved ? BookingStatus::Approved : BookingStatus::Pending,
                ]);
            }, attempts: 5);
        } catch (QueryException $exception) {
            if ($this->isExclusionViolation($exception)) {
                throw ValidationException::withMessages([
                    'start_time' => 'That slot was just taken by another approved session. Pick another time.',
                ]);
            }

            throw $exception;
        }

        $booking->refresh();

        if ($previousSession !== null) {
            $this->safeNotify(fn () => $this->notifications->bookingRescheduled($booking, $previousSession, $changeNote));
            $this->safeNotify(fn () => $this->reminders->syncBooking($booking));
        }

        return $booking;
    }

    public function cancel(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Pending, BookingStatus::Quoted, BookingStatus::Approved]);

        if ($actor->isClient() && ! $booking->isCancellableByClient()) {
            $cutoff = (int) StudioSetting::get('cancellation_cutoff_hours', 48);
            throw ValidationException::withMessages([
                'booking' => 'Online cancellation closes '.$cutoff.' hours before the session. Please contact the studio directly.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Cancelled,
            'admin_notes' => $reason ? $this->appendNote($booking->admin_notes, 'Cancelled: '.$reason) : $booking->admin_notes,
        ]);

        $this->safeNotify(fn () => $this->notifications->bookingCancelled($booking, $reason));
        $this->safeNotify(fn () => $this->reminders->cancelForBooking($booking));

        return $booking->fresh();
    }

    public function complete(Booking $booking): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Approved]);

        $booking->update(['status' => BookingStatus::Completed]);
        $this->safeNotify(fn () => $this->notifications->bookingCompleted($booking));
        $this->safeNotify(fn () => $this->reminders->cancelForBooking($booking));

        return $booking->fresh();
    }

    /**
     * Attach a custom quotation and optional admin discount.
     */
    public function quote(Booking $booking, User $admin, string $quoteAmount, string $discount = '0'): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Pending, BookingStatus::Quoted]);

        $quoteCents = money_to_cents($quoteAmount);
        $discountCents = money_to_cents($discount);
        $subtotalCents = money_to_cents($booking->subtotal);

        if ($quoteCents <= 0) {
            throw ValidationException::withMessages(['custom_quote_amount' => 'Enter a custom quote greater than zero.']);
        }

        if ($discountCents < 0 || $discountCents > $subtotalCents + $quoteCents) {
            throw ValidationException::withMessages(['discount_amount' => 'The discount cannot exceed the booking total.']);
        }

        $totalCents = $subtotalCents + $quoteCents - $discountCents;

        $booking->update([
            'custom_quote_amount' => cents_to_money($quoteCents),
            'discount_amount' => cents_to_money($discountCents),
            'total_amount' => cents_to_money($totalCents),
            'downpayment_required' => $this->pricing->downpayment(cents_to_money($totalCents)),
            'status' => BookingStatus::Quoted,
            'admin_notes' => $this->appendNote($booking->admin_notes, 'Custom quotation sent: '.peso($quoteAmount)),
        ]);

        return $booking->fresh();
    }

    public function acceptQuote(Booking $booking): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Quoted]);

        $booking->update(['status' => BookingStatus::Pending]);

        return $booking->fresh();
    }

    public function declineQuote(Booking $booking): Booking
    {
        $this->assertStatus($booking, [BookingStatus::Quoted]);

        $booking->update([
            'status' => BookingStatus::Cancelled,
            'admin_notes' => $this->appendNote($booking->admin_notes, 'Client declined the custom quotation.'),
        ]);

        return $booking->fresh();
    }

    public static function reference(?Carbon $date = null): string
    {
        return 'PS-'.($date ?? now())->format('Ymd').'-'.strtoupper(Str::random(4));
    }

    private function generateReference(): string
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $candidate = self::reference();

            if (! Booking::query()->where('booking_reference', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw ValidationException::withMessages([
            'booking' => 'We could not generate a booking reference. Please try again.',
        ]);
    }

    private function normaliseTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @return array<string, string>|null
     */
    private function cleanPreferences(array $preferences): ?array
    {
        $clean = collect($preferences)
            ->only(['theme', 'color_palette', 'backdrop', 'poses'])
            ->map(fn ($value) => is_string($value) ? trim($value) : $value)
            ->filter(fn ($value) => filled($value))
            ->all();

        return $clean === [] ? null : $clean;
    }

    private function appendNote(?string $existing, string $note): string
    {
        $line = '['.now()->format('M j, Y g:i A').'] '.$note;

        return filled($existing) ? $existing."\n".$line : $line;
    }

    private function assertStatus(Booking $booking, array $statuses): void
    {
        if (! in_array($booking->status, $statuses, true)) {
            throw ValidationException::withMessages([
                'booking' => 'This action is not available while the booking is '.strtolower($booking->status->label()).'.',
            ]);
        }
    }

    private function isExclusionViolation(QueryException $exception): bool
    {
        return $exception->getCode() === '23P01'
            || str_contains($exception->getMessage(), 'no_overlapping_approved_bookings');
    }

    private function safeNotify(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Confirmed total used by dashboard widgets.
     */
    public function confirmedRevenue(?Carbon $month = null): string
    {
        $query = \App\Models\Payment::query()->where('status', PaymentStatus::Confirmed->value);

        if ($month) {
            $query->whereBetween('payment_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
        }

        return (string) $query->sum('amount');
    }
}
