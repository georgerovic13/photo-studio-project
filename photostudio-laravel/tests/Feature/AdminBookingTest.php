<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ClientNotification;
use App\Models\Package;
use App\Models\StudioSetting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Carbon $validDate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        $this->admin = User::factory()->admin()->create();

        $this->validDate = Carbon::today()->addDays(7);
        while (! in_array($this->validDate->dayOfWeek, StudioSetting::availableDays(), true)) {
            $this->validDate->addDay();
        }
    }

    public function test_admin_can_approve_pending_booking(): void
    {
        Mail::fake();
        $package = Package::factory()->create(['duration_minutes' => 60]);
        $booking = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $booking));

        $response->assertSessionHas('success', fn ($message) => str_contains($message, 'In-app alert saved.'));
        $fresh = $booking->fresh();
        $this->assertEquals(BookingStatus::Approved, $fresh->status);
        $this->assertEquals($this->admin->id, $fresh->approved_by);
        $this->assertNotNull($fresh->approved_at);
        $this->assertDatabaseHas('client_notifications', [
            'booking_id' => $booking->id,
            'type' => 'booking_approved',
            'client_id' => $booking->client_id,
        ]);
        Mail::assertNothingSent();
    }

    public function test_admin_cannot_approve_overlapping_pending_booking(): void
    {
        $package = Package::factory()->create(['duration_minutes' => 60]);

        // First booking approved for 10:00 - 11:00
        $booking1 = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Pending,
        ]);

        $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $booking1));
        $this->assertEquals(BookingStatus::Approved, $booking1->fresh()->status);

        // Second pending booking on same day 10:30 - 11:30 (overlaps)
        $booking2 = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '10:30:00',
            'end_time' => '11:30:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $booking2));

        $response->assertSessionHasErrors('start_time');
        $this->assertEquals(BookingStatus::Pending, $booking2->fresh()->status);
    }

    public function test_admin_can_reject_booking_with_reason(): void
    {
        Mail::fake();
        $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);

        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.reject', $booking), [
            'reason' => 'Photographer unavailable due to masterclass.',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(BookingStatus::Rejected, $booking->fresh()->status);
        $this->assertStringContainsString('Photographer unavailable', $booking->fresh()->admin_notes);
        $alert = ClientNotification::query()->where('booking_id', $booking->id)->where('type', 'booking_rejected')->sole();
        $this->assertStringContainsString('Photographer unavailable due to masterclass.', $alert->message);
        Mail::assertNothingSent();
    }

    public function test_admin_can_reject_booking_without_a_reason(): void
    {
        Mail::fake();
        $booking = Booking::factory()->create(['status' => BookingStatus::Pending]);

        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.reject', $booking));

        $response->assertSessionHas('success');
        $this->assertEquals(BookingStatus::Rejected, $booking->fresh()->status);
        $this->assertDatabaseHas('client_notifications', [
            'booking_id' => $booking->id,
            'type' => 'booking_rejected',
        ]);
        Mail::assertNothingSent();
    }

    public function test_admin_can_cancel_booking_and_keep_the_in_app_alert_without_sending_email(): void
    {
        Mail::fake();
        $booking = Booking::factory()->create(['status' => BookingStatus::Approved]);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.cancel', $booking), [
                'reason' => 'The studio is unavailable on this date.',
            ])
            ->assertSessionHas('success');

        $this->assertEquals(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertDatabaseHas('client_notifications', [
            'booking_id' => $booking->id,
            'client_id' => $booking->client_id,
            'type' => 'booking_cancelled',
        ]);

        $alert = ClientNotification::query()->where('booking_id', $booking->id)->where('type', 'booking_cancelled')->sole();
        $this->assertStringContainsString('The studio is unavailable on this date.', $alert->message);
        Mail::assertNothingSent();
    }

    public function test_admin_can_reschedule_booking(): void
    {
        Mail::fake();
        $package = Package::factory()->create(['duration_minutes' => 60]);
        $booking = Booking::factory()->create([
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Approved,
        ]);
        $previousSession = $booking->session_label;

        // Reschedule to 14:00 on same day
        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.reschedule', $booking), [
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '14:00',
            'reschedule_notes' => 'Adjusted per client telephone request.',
        ]);

        $response->assertSessionHas('success');
        $fresh = $booking->fresh();
        $this->assertEquals('14:00:00', $fresh->start_time);
        $this->assertEquals('15:00:00', $fresh->end_time);
        $this->assertDatabaseHas('client_notifications', [
            'booking_id' => $booking->id,
            'type' => 'booking_rescheduled',
        ]);
        $alert = ClientNotification::query()->where('booking_id', $booking->id)->where('type', 'booking_rescheduled')->sole();
        $this->assertStringContainsString($previousSession, $alert->message);
        $this->assertStringContainsString($fresh->session_label, $alert->message);
        $this->assertStringContainsString('Adjusted per client telephone request.', $alert->message);
        Mail::assertNothingSent();
    }

    public function test_admin_can_mark_booking_completed(): void
    {
        $booking = Booking::factory()->create(['status' => BookingStatus::Approved]);

        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.complete', $booking));

        $response->assertSessionHas('success');
        $this->assertEquals(BookingStatus::Completed, $booking->fresh()->status);
    }

    public function test_admin_can_send_custom_quote(): void
    {
        $booking = Booking::factory()->create([
            'subtotal' => 5000.00,
            'total_amount' => 5000.00,
            'status' => BookingStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.bookings.quote', $booking), [
            'custom_quote_amount' => 2000.00,
            'discount_amount' => 500.00,
        ]);

        $response->assertSessionHas('success');
        $fresh = $booking->fresh();
        $this->assertEquals(BookingStatus::Quoted, $fresh->status);
        $this->assertEquals('2000.00', $fresh->custom_quote_amount);
        $this->assertEquals('500.00', $fresh->discount_amount);
        $this->assertEquals('6500.00', $fresh->total_amount); // 5000 + 2000 - 500
    }

    public function test_admin_can_approve_pending_booking_scheduled_within_lead_time_and_view_on_calendar(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00'));

        try {
            StudioSetting::put('min_lead_days', '2');
            $package = Package::factory()->create(['duration_minutes' => 60]);

            $todayBooking = Booking::factory()->create([
                'package_id' => $package->id,
                'session_date' => Carbon::today()->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'duration_minutes' => 60,
                'status' => BookingStatus::Pending,
            ]);

            $tomorrowBooking = Booking::factory()->create([
                'package_id' => $package->id,
                'session_date' => Carbon::tomorrow()->toDateString(),
                'start_time' => '13:00:00',
                'end_time' => '14:00:00',
                'duration_minutes' => 60,
                'status' => BookingStatus::Pending,
            ]);

            $todayResponse = $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $todayBooking));
            $todayResponse->assertSessionHasNoErrors();
            $todayResponse->assertSessionHas('success', fn ($message) => str_contains($message, $todayBooking->booking_reference.' approved.'));
            $this->assertEquals(BookingStatus::Approved, $todayBooking->fresh()->status);

            $tomorrowResponse = $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $tomorrowBooking));
            $tomorrowResponse->assertSessionHasNoErrors();
            $tomorrowResponse->assertSessionHas('success', fn ($message) => str_contains($message, $tomorrowBooking->booking_reference.' approved.'));
            $this->assertEquals(BookingStatus::Approved, $tomorrowBooking->fresh()->status);

            $calendarResponse = $this->actingAs($this->admin)->getJson(route('admin.calendar.events', [
                'start' => Carbon::today()->toDateString(),
                'end' => Carbon::today()->addDays(3)->toDateString(),
            ]));

            $calendarResponse->assertOk();
            $events = collect($calendarResponse->json())->keyBy('id');
            $this->assertSame('#1f7a5c', $events->get('booking-'.$todayBooking->id)['backgroundColor']);
            $this->assertSame('#1f7a5c', $events->get('booking-'.$tomorrowBooking->id)['backgroundColor']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_cannot_approve_overlapping_pending_booking_within_lead_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00'));

        try {
            StudioSetting::put('min_lead_days', '2');
            $package = Package::factory()->create(['duration_minutes' => 60]);
            $tomorrow = Carbon::tomorrow()->toDateString();

            $first = Booking::factory()->create([
                'package_id' => $package->id,
                'session_date' => $tomorrow,
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'duration_minutes' => 60,
                'status' => BookingStatus::Pending,
            ]);

            $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $first))
                ->assertSessionHasNoErrors();
            $this->assertEquals(BookingStatus::Approved, $first->fresh()->status);

            $overlapping = Booking::factory()->create([
                'package_id' => $package->id,
                'session_date' => $tomorrow,
                'start_time' => '10:30:00',
                'end_time' => '11:30:00',
                'duration_minutes' => 60,
                'status' => BookingStatus::Pending,
            ]);

            $response = $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $overlapping));
            $response->assertSessionHasErrors('start_time');
            $this->assertEquals(BookingStatus::Pending, $overlapping->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_cannot_approve_cancelled_or_rejected_booking_within_lead_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00'));

        try {
            StudioSetting::put('min_lead_days', '2');
            $package = Package::factory()->create(['duration_minutes' => 60]);
            $tomorrow = Carbon::tomorrow()->toDateString();

            $cancelled = Booking::factory()->create([
                'package_id' => $package->id,
                'session_date' => $tomorrow,
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'duration_minutes' => 60,
                'status' => BookingStatus::Cancelled,
            ]);

            $rejected = Booking::factory()->create([
                'package_id' => $package->id,
                'session_date' => $tomorrow,
                'start_time' => '13:00:00',
                'end_time' => '14:00:00',
                'duration_minutes' => 60,
                'status' => BookingStatus::Rejected,
            ]);

            $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $cancelled))
                ->assertSessionHasErrors('booking');
            $this->assertEquals(BookingStatus::Cancelled, $cancelled->fresh()->status);

            $this->actingAs($this->admin)->patch(route('admin.bookings.approve', $rejected))
                ->assertSessionHasErrors('booking');
            $this->assertEquals(BookingStatus::Rejected, $rejected->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }
}
