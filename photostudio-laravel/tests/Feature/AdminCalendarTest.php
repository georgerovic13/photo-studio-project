<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\ScheduleBlock;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_calendar_displays_all_four_legend_items_above_calendar_grid(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.calendar.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'class="calendar-legend',
            '#1f7a5c',
            'Approved session',
            '#c48a2c',
            'Pending review',
            '#2b7a9b',
            'Quoted',
            '#a9a39a',
            'Unavailable block',
            'id="studioCalendar"',
        ], false);
    }

    public function test_admin_calendar_events_match_legend_status_colors(): void
    {
        $sessionDate = Carbon::today()->addDays(5)->toDateString();
        $package = Package::factory()->create(['duration_minutes' => 60]);

        $approved = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $sessionDate,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status' => BookingStatus::Approved,
        ]);

        $pending = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $sessionDate,
            'start_time' => '11:00:00',
            'end_time' => '12:00:00',
            'status' => BookingStatus::Pending,
        ]);

        $quoted = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $sessionDate,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'status' => BookingStatus::Quoted,
        ]);

        $completed = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $sessionDate,
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'status' => BookingStatus::Completed,
        ]);

        $block = ScheduleBlock::create([
            'block_date' => $sessionDate,
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'reason' => 'Equipment maintenance',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('admin.calendar.events', [
            'start' => Carbon::today()->toDateString(),
            'end' => Carbon::today()->addDays(10)->toDateString(),
        ]));

        $response->assertOk();

        $events = collect($response->json())->keyBy('id');

        $this->assertSame('#1f7a5c', $events->get('booking-'.$approved->id)['backgroundColor']);
        $this->assertSame('#1f7a5c', $events->get('booking-'.$completed->id)['backgroundColor']);
        $this->assertSame('#c48a2c', $events->get('booking-'.$pending->id)['backgroundColor']);
        $this->assertSame('#2b7a9b', $events->get('booking-'.$quoted->id)['backgroundColor']);
        $this->assertSame('#a9a39a', $events->get('block-'.$block->id)['backgroundColor']);
    }
}
