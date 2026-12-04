<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\Booking;
use App\Models\Package;
use App\Models\ScheduleBlock;
use App\Models\StudioSetting;
use App\Models\User;
use App\Services\ScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private ScheduleService $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->schedule = new ScheduleService();

        // Setup baseline settings
        StudioSetting::put('business_open_time', '09:00');
        StudioSetting::put('business_close_time', '18:00');
        StudioSetting::put('available_days', '1,2,3,4,5,6'); // Mon-Sat (Sunday 0 closed)
        StudioSetting::put('min_lead_days', '2');
        StudioSetting::put('max_advance_days', '60');
        StudioSetting::put('slot_interval_minutes', '30');
    }

    public function test_rejects_booking_inside_lead_time(): void
    {
        // Tomorrow is within 2 days lead time
        $tomorrow = Carbon::today()->addDay();

        $check = $this->schedule->check($tomorrow, '10:00', 60);

        $this->assertFalse($check['ok']);
        $this->assertStringContainsString('lead time', $check['message']);
    }

    public function test_rejects_booking_on_closed_day(): void
    {
        // Find next Sunday (dayOfWeek = 0)
        $sunday = Carbon::today()->next(Carbon::SUNDAY);
        if ($sunday->diffInDays(Carbon::today()) < 2) {
            $sunday = $sunday->addWeek();
        }

        $check = $this->schedule->check($sunday, '10:00', 60);

        $this->assertFalse($check['ok']);
        $this->assertStringContainsString('closed on Sunday', $check['message']);
    }

    public function test_rejects_session_ending_after_business_close(): void
    {
        // Find valid open day (e.g. Wednesday 7 days ahead)
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        // Starts at 17:00, 120 minutes -> ends at 19:00 (after 18:00 close)
        $check = $this->schedule->check($date, '17:00', 120);

        $this->assertFalse($check['ok']);
        $this->assertStringContainsString('after closing time', $check['message']);
    }

    public function test_rejects_slot_misaligned_with_interval(): void
    {
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        // 10:15 with 30-minute interval
        $check = $this->schedule->check($date, '10:15', 60);

        $this->assertFalse($check['ok']);
        $this->assertStringContainsString('intervals', $check['message']);
    }

    public function test_rejects_overlap_with_schedule_block(): void
    {
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        ScheduleBlock::create([
            'block_date' => $date->toDateString(),
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'reason' => 'Maintenance',
        ]);

        // Attempt booking overlapping 13:30 to 14:30
        $check = $this->schedule->check($date, '13:30', 60);

        $this->assertFalse($check['ok']);
        $this->assertStringContainsString('unavailable period', $check['message']);
    }

    public function test_rejects_overlap_with_approved_booking(): void
    {
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        $client = User::factory()->create();
        $package = Package::factory()->create(['duration_minutes' => 120]);

        Booking::create([
            'booking_reference' => 'PS-'.date('Ymd', $date->timestamp).'-9999',
            'client_id' => $client->id,
            'package_id' => $package->id,
            'booking_type' => BookingType::AsIs,
            'session_date' => $date->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'duration_minutes' => 120,
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'downpayment_required' => 1500.00,
            'status' => BookingStatus::Approved,
        ]);

        // Try booking 11:00 to 12:00 (overlaps approved booking)
        $check = $this->schedule->check($date, '11:00', 60);

        $this->assertFalse($check['ok']);
        $this->assertStringContainsString('overlaps an approved session', $check['message']);
    }

    public function test_rejects_slots_occupied_by_pending_and_quoted_bookings(): void
    {
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        $client = User::factory()->create();
        $package = Package::factory()->create(['duration_minutes' => 60]);

        foreach ([
            ['reference' => 'PENDING1', 'status' => BookingStatus::Pending, 'start' => '10:00:00'],
            ['reference' => 'QUOTED01', 'status' => BookingStatus::Quoted, 'start' => '12:00:00'],
        ] as $booking) {
            Booking::create([
                'booking_reference' => 'PS-'.date('Ymd', $date->timestamp).'-'.$booking['reference'],
                'client_id' => $client->id,
                'package_id' => $package->id,
                'booking_type' => BookingType::AsIs,
                'session_date' => $date->toDateString(),
                'start_time' => $booking['start'],
                'end_time' => Carbon::parse($booking['start'])->addHour()->format('H:i:s'),
                'duration_minutes' => 60,
                'subtotal' => 2500.00,
                'total_amount' => 2500.00,
                'downpayment_required' => 750.00,
                'status' => $booking['status'],
            ]);
        }

        $slots = collect($this->schedule->slotsForDate($date, 60)['slots'])->keyBy('time');

        $this->assertFalse($this->schedule->check($date, '10:00', 60)['ok']);
        $this->assertFalse($this->schedule->check($date, '12:00', 60)['ok']);
        $this->assertFalse($slots['10:00']['available']);
        $this->assertFalse($slots['12:00']['available']);
        $this->assertTrue($slots['13:30']['available']);
    }

    public function test_accepts_valid_open_slot(): void
    {
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        $check = $this->schedule->check($date, '10:00', 60);

        $this->assertTrue($check['ok']);
        $this->assertNull($check['message']);
    }

    public function test_cleanup_buffer_on_finish_time_blocks_subsequent_slot(): void
    {
        $date = Carbon::today()->addDays(7);
        while ($date->dayOfWeek === 0) {
            $date->addDay();
        }

        $client = User::factory()->create();
        $package = Package::factory()->create(['duration_minutes' => 60]);

        // Approved booking from 09:00 to 10:00
        Booking::create([
            'booking_reference' => 'PS-'.date('Ymd', $date->timestamp).'-BUFFER1',
            'client_id' => $client->id,
            'package_id' => $package->id,
            'booking_type' => BookingType::AsIs,
            'session_date' => $date->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'duration_minutes' => 60,
            'subtotal' => 2500.00,
            'total_amount' => 2500.00,
            'downpayment_required' => 750.00,
            'status' => BookingStatus::Approved,
        ]);

        // Verify slots: 10:00 AM should be unavailable due to 30min buffer, 10:30 AM should be available
        $slots = $this->schedule->slotsForDate($date, 60)['slots'];
        $slotMap = collect($slots)->keyBy('time');

        $this->assertFalse($slotMap['09:00']['available']);
        $this->assertFalse($slotMap['09:30']['available']);
        $this->assertFalse($slotMap['10:00']['available'], '10:00 AM must be unavailable due to cleanup buffer');
        $this->assertTrue($slotMap['10:30']['available'], '10:30 AM must be available after cleanup buffer');

        // Verify check() rejects 10:00
        $check10 = $this->schedule->check($date, '10:00', 60);
        $this->assertFalse($check10['ok']);
        $this->assertStringContainsString('cleanup buffer', $check10['message']);

        // Verify check() accepts 10:30
        $check1030 = $this->schedule->check($date, '10:30', 60);
        $this->assertTrue($check1030['ok']);
    }
}
