<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ScheduleBlock;
use App\Models\StudioSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class ScheduleService
{
    /**
     * Serialize booking writes while the availability check and booking change run.
     */
    public function lockBookingSchedule(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            $connection->statement('PRAGMA busy_timeout = 5000');
            $locked = $connection->table('studio_settings')
                ->where('key', 'cleanup_buffer_minutes')
                ->update(['value' => DB::raw('value')]);

            if ($locked === 0) {
                throw new LogicException('Studio settings must be seeded before booking schedules can be locked.');
            }

            return;
        }

        $locked = StudioSetting::query()
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (! $locked) {
            throw new LogicException('Studio settings must be seeded before booking schedules can be locked.');
        }
    }

    /**
     * Validate a proposed session slot.
     *
     * @return array{ok:bool, message:?string}
     */
    public function check(
        Carbon $date,
        string $startTime,
        int $durationMinutes,
        ?int $excludeBookingId = null,
        bool $enforceLeadTime = true,
    ): array {
        $date = $date->copy()->startOfDay();
        $durationMinutes = max(1, $durationMinutes);
        $startMinutes = $this->toMinutes($startTime);
        $endMinutes = $startMinutes + $durationMinutes;

        $open = $this->toMinutes((string) StudioSetting::get('business_open_time', '09:00'));
        $close = $this->toMinutes((string) StudioSetting::get('business_close_time', '18:00'));

        $lead = (int) StudioSetting::get('min_lead_days', 2);
        $advance = (int) StudioSetting::get('max_advance_days', 120);
        $interval = max(5, (int) StudioSetting::get('slot_interval_minutes', 30));

        $today = Carbon::today();

        if ($enforceLeadTime && $date->lt($today->copy()->addDays($lead))) {
            return $this->fail('Bookings need at least '.$lead.' days of lead time. The earliest date is '.$today->copy()->addDays($lead)->format('M j, Y').'.');
        }

        if (! $enforceLeadTime && $date->lt($today)) {
            return $this->fail('Cannot approve or schedule a session for a past date.');
        }

        if ($date->gt($today->copy()->addDays($advance))) {
            return $this->fail('Bookings open up to '.$advance.' days ahead. Please choose an earlier date.');
        }

        if (! in_array($date->dayOfWeek, StudioSetting::availableDays(), true)) {
            return $this->fail('The studio is closed on '.$date->format('l').'s. Please pick another day.');
        }

        if (($startMinutes - $open) % $interval !== 0) {
            return $this->fail('Start times must be in '.$interval.'-minute intervals.');
        }

        if ($startMinutes < $open) {
            return $this->fail('The studio opens at '.$this->label($open).'. Pick a later start time.');
        }

        if ($endMinutes > $close) {
            return $this->fail('This session would end at '.$this->label($endMinutes).', after closing time ('.$this->label($close).'). Choose an earlier start or a shorter selection.');
        }

        $buffer = $this->bufferMinutes();
        $endWithBuffer = $endMinutes + $buffer;

        $block = ScheduleBlock::query()
            ->whereDate('block_date', $date->toDateString())
            ->where('start_time', '<', $this->timeString($endWithBuffer))
            ->where('end_time', '>', $this->timeString($startMinutes))
            ->exists();

        if ($block) {
            return $this->fail('That time overlaps an unavailable period set by the studio. Please choose another slot.');
        }

        $overlappingBookings = Booking::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', BookingStatus::activeValues())
            ->when($excludeBookingId, fn ($query) => $query->whereKeyNot($excludeBookingId))
            ->get(['id', 'status', 'start_time', 'end_time'])
            ->filter(function ($booking) use ($startMinutes, $endWithBuffer, $buffer) {
                $bStart = $this->toMinutes($booking->start_time);
                $bEndWithBuffer = $this->toMinutes($booking->end_time) + $buffer;

                return $startMinutes < $bEndWithBuffer && $endWithBuffer > $bStart;
            });

        if ($overlappingBookings->isNotEmpty()) {
            $next = $this->suggestedSlots($date, $durationMinutes, $excludeBookingId, 2, $enforceLeadTime);
            $hasApproved = $overlappingBookings->contains(fn ($booking) => $booking->status === BookingStatus::Approved);
            $prefix = $hasApproved
                ? 'That time overlaps an approved session or its cleanup buffer.'
                : 'That time is already reserved by a pending booking or its cleanup buffer.';

            return $this->fail(
                $prefix.($next === [] ? ' Please try another date.' : ' Next available: '.implode(', ', $next).'.')
            );
        }

        return ['ok' => true, 'message' => null];
    }

    public function assertAvailable(
        Carbon|\DateTimeInterface|string $date,
        string $startTime,
        int $durationMinutes,
        ?int $excludeBookingId = null,
        bool $enforceLeadTime = true,
    ): void {
        $date = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $check = $this->check($date, $startTime, $durationMinutes, $excludeBookingId, $enforceLeadTime);

        if (! $check['ok']) {
            throw ValidationException::withMessages(['start_time' => $check['message']]);
        }
    }

    /**
     * Slots for a given day, including taken slots so the UI can show them disabled.
     *
     * @return array{date:string, open:bool, message:?string, slots:array<int,array{time:string,label:string,available:bool}>}
     */
    public function slotsForDate(
        Carbon|\DateTimeInterface|string $date,
        int $durationMinutes,
        ?int $excludeBookingId = null,
        bool $enforceLeadTime = true,
    ): array {
        $date = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $date->startOfDay();
        $durationMinutes = max(1, $durationMinutes);

        $dateCheck = $this->dateAvailability($date, $enforceLeadTime);

        if ($dateCheck !== null) {
            return [
                'date' => $date->toDateString(),
                'open' => false,
                'message' => $dateCheck,
                'slots' => [],
            ];
        }

        $open = $this->toMinutes((string) StudioSetting::get('business_open_time', '09:00'));
        $close = $this->toMinutes((string) StudioSetting::get('business_close_time', '18:00'));
        $interval = max(5, (int) StudioSetting::get('slot_interval_minutes', 30));
        $buffer = $this->bufferMinutes();

        $blocks = ScheduleBlock::query()
            ->whereDate('block_date', $date->toDateString())
            ->get(['start_time', 'end_time'])
            ->map(fn ($b) => [
                'start' => $this->toMinutes($b->start_time),
                'end' => $this->toMinutes($b->end_time),
            ]);

        $bookings = Booking::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', BookingStatus::activeValues())
            ->when($excludeBookingId, fn ($query) => $query->whereKeyNot($excludeBookingId))
            ->get(['start_time', 'end_time'])
            ->map(fn ($b) => [
                'start' => $this->toMinutes($b->start_time),
                'end' => $this->toMinutes($b->end_time),
            ]);

        $slots = [];

        for ($start = $open; $start + $durationMinutes <= $close; $start += $interval) {
            $end = $start + $durationMinutes;
            $endWithBuffer = $end + $buffer;

            $blocked = $blocks->contains(function ($block) use ($start, $endWithBuffer) {
                return $start < $block['end'] && $endWithBuffer > $block['start'];
            });

            $taken = $bookings->contains(function ($booking) use ($start, $endWithBuffer, $buffer) {
                $bEndWithBuffer = $booking['end'] + $buffer;

                return $start < $bEndWithBuffer && $endWithBuffer > $booking['start'];
            });

            $slots[] = [
                'time' => substr($this->timeString($start), 0, 5),
                'label' => $this->label($start),
                'available' => ! $blocked && ! $taken,
            ];
        }

        return [
            'date' => $date->toDateString(),
            'open' => $slots !== [],
            'message' => $slots === [] ? 'The selection is too long for the remaining studio hours on this day.' : null,
            'slots' => $slots,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function suggestedSlots(
        Carbon $date,
        int $durationMinutes,
        ?int $excludeBookingId = null,
        int $limit = 3,
        bool $enforceLeadTime = true,
    ): array {
        $slots = $this->slotsForDate($date, $durationMinutes, $excludeBookingId, $enforceLeadTime)['slots'];
        $free = array_values(array_filter($slots, fn ($slot) => $slot['available']));

        if ($free === [] && $this->dateAvailability($date, $enforceLeadTime) === null) {
            for ($offset = 1; $offset <= 7; $offset++) {
                $nextDate = $date->copy()->addDays($offset);
                $candidate = $this->slotsForDate($nextDate, $durationMinutes, $excludeBookingId, $enforceLeadTime);

                if ($candidate['slots'] !== []) {
                    $free = array_values(array_filter($candidate['slots'], fn ($slot) => $slot['available']));

                    if ($free !== []) {
                        return array_map(
                            fn ($slot) => $nextDate->format('M j').' at '.$slot['label'],
                            array_slice($free, 0, $limit)
                        );
                    }
                }
            }
        }

        return array_map(fn ($slot) => $slot['label'], array_slice($free, 0, $limit));
    }

    public function bufferMinutes(): int
    {
        return max(0, (int) StudioSetting::get('cleanup_buffer_minutes', 30));
    }

    public function endTime(string $startTime, int $durationMinutes): string
    {
        return $this->timeString($this->toMinutes($startTime) + $durationMinutes);
    }

    public function dateAvailability(Carbon $date, bool $enforceLeadTime = true): ?string
    {
        $date = $date->copy()->startOfDay();
        $lead = (int) StudioSetting::get('min_lead_days', 2);
        $advance = (int) StudioSetting::get('max_advance_days', 120);
        $today = Carbon::today();

        if ($enforceLeadTime && $date->lt($today->copy()->addDays($lead))) {
            return 'Bookings need at least '.$lead.' days of lead time. The earliest date is '.$today->copy()->addDays($lead)->format('M j, Y').'.';
        }

        if (! $enforceLeadTime && $date->lt($today)) {
            return 'Cannot approve or schedule a session for a past date.';
        }

        if ($date->gt($today->copy()->addDays($advance))) {
            return 'Bookings open up to '.$advance.' days ahead. Please choose an earlier date.';
        }

        if (! in_array($date->dayOfWeek, StudioSetting::availableDays(), true)) {
            return 'The studio is closed on '.$date->format('l').'s.';
        }

        return null;
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }

    private function toMinutes(string $time): int
    {
        $parts = explode(':', $time);

        return ((int) ($parts[0] ?? 0) * 60) + (int) ($parts[1] ?? 0);
    }

    private function timeString(int $minutes): string
    {
        $minutes = max(0, $minutes);

        return str_pad((string) intdiv($minutes, 60), 2, '0', STR_PAD_LEFT).':'
            .str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).':00';
    }

    private function label(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hour = intdiv($minutes, 60);
        $min = $minutes % 60;
        $period = $hour >= 12 ? 'PM' : 'AM';
        $hour = $hour % 12 ?: 12;

        return $min === 0
            ? $hour.':00 '.$period
            : $hour.':'.str_pad((string) $min, 2, '0', STR_PAD_LEFT).' '.$period;
    }
}
