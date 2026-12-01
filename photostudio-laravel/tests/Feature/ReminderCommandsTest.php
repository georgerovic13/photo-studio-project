<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Jobs\SendBookingMail;
use App\Models\Booking;
use App\Models\BookingReminder;
use App\Models\ClientNotification;
use App\Models\NotificationLog;
use App\Models\Package;
use App\Models\User;
use App\Services\BookingReminderService;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReminderCommandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_upcoming_session_alerts_are_created_at_all_three_offsets_and_are_deduplicated(): void
    {
        $now = Carbon::parse('2026-11-27 09:00:00', config('app.timezone'));
        Carbon::setTestNow($now);
        Mail::fake();

        $client = User::factory()->create();
        $package = Package::factory()->create();

        foreach ([
            $now->copy()->addDay(),
            $now->copy()->addHour(),
            $now->copy()->addMinutes(5),
        ] as $sessionStart) {
            Booking::factory()->create([
                'client_id' => $client->id,
                'package_id' => $package->id,
                'session_date' => $sessionStart->toDateString(),
                'start_time' => $sessionStart->format('H:i:s'),
                'end_time' => $sessionStart->copy()->addHours(2)->format('H:i:s'),
                'status' => BookingStatus::Approved,
            ]);
        }

        $this->artisan('studio:upcoming-reminders')->assertSuccessful();
        $this->artisan('studio:upcoming-reminders')->assertSuccessful();

        $this->assertSame(3, ClientNotification::query()->where('type', 'session_reminder')->count());
        $this->assertSame(9, BookingReminder::query()->count());
        $this->assertSame(3, BookingReminder::query()->where('status', 'sent')->count());
        Mail::assertNothingSent();
    }

    public function test_reminders_for_rescheduled_sessions_are_cancelled_before_they_are_sent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 09:00:00', config('app.timezone')));
        Mail::fake();

        $booking = Booking::factory()->approved()->create([
            'session_date' => today()->toDateString(),
            'start_time' => '09:05:00',
            'end_time' => '11:05:00',
        ]);
        $reminders = app(BookingReminderService::class);
        $reminders->syncBooking($booking);
        $fiveMinuteReminder = $booking->reminders()->where('reminder_type', 'five_minutes')->firstOrFail();

        $booking->update([
            'session_date' => today()->addDays(3)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
        ]);
        $reminders->syncBooking($booking->fresh());
        $this->artisan('studio:upcoming-reminders')->assertSuccessful();

        $this->assertSame('cancelled', $fiveMinuteReminder->fresh()->status);
        $this->assertDatabaseMissing('client_notifications', [
            'booking_id' => $booking->id,
            'booking_reminder_id' => $fiveMinuteReminder->id,
        ]);
        Mail::assertNothingSent();
    }

    public function test_cancelled_and_rejected_bookings_do_not_send_due_reminders(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 09:00:00', config('app.timezone')));
        Mail::fake();
        $reminders = app(BookingReminderService::class);
        $bookings = collect([BookingStatus::Cancelled, BookingStatus::Rejected])->map(function (BookingStatus $status) use ($reminders) {
            $booking = Booking::factory()->approved()->create([
                'session_date' => today()->toDateString(),
                'start_time' => '09:05:00',
                'end_time' => '11:05:00',
            ]);
            $reminders->syncBooking($booking);
            $booking->update(['status' => $status]);

            return $booking;
        });

        $this->artisan('studio:upcoming-reminders')->assertSuccessful();

        foreach ($bookings as $booking) {
            $this->assertSame('cancelled', $booking->reminders()->where('reminder_type', 'five_minutes')->firstOrFail()->status);
        }

        $this->assertSame(0, ClientNotification::query()->where('type', 'session_reminder')->count());
        Mail::assertNothingSent();
    }

    public function test_queued_booking_email_jobs_are_cancelled_without_sending(): void
    {
        Mail::fake();
        $booking = Booking::factory()->create();
        $log = NotificationLog::query()->create([
            'booking_id' => $booking->id,
            'recipient_email' => $booking->client->email,
            'recipient_name' => $booking->client->name,
            'type' => 'booking_approved',
            'subject' => 'Booking update',
            'status' => 'queued',
            'payload' => [],
        ]);

        (new SendBookingMail($log->id))->handle();

        $this->assertSame('cancelled', $log->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_legacy_queued_reminder_is_recovered_as_an_in_app_alert(): void
    {
        $now = Carbon::parse('2026-11-27 09:00:00', config('app.timezone'));
        Carbon::setTestNow($now);
        Mail::fake();

        $booking = Booking::factory()->approved()->create([
            'session_date' => $now->toDateString(),
            'start_time' => $now->copy()->addMinutes(5)->format('H:i:s'),
            'end_time' => $now->copy()->addHours(2)->addMinutes(5)->format('H:i:s'),
        ]);
        $reminder = BookingReminder::query()->create([
            'booking_id' => $booking->id,
            'reminder_type' => 'five_minutes',
            'session_starts_at' => $booking->sessionStartsAt(),
            'scheduled_notification_at' => $now->copy()->subSeconds(30),
            'status' => 'queued',
        ]);
        DB::table('booking_reminders')
            ->where('id', $reminder->id)
            ->update([
                'created_at' => $now->copy()->subMinutes(6),
                'updated_at' => $now->copy()->subMinutes(6),
            ]);

        $this->artisan('studio:upcoming-reminders')->assertSuccessful();

        $this->assertSame('sent', $reminder->fresh()->status);
        $this->assertDatabaseHas('client_notifications', [
            'booking_id' => $booking->id,
            'booking_reminder_id' => $reminder->id,
            'type' => 'session_reminder',
        ]);
        Mail::assertNothingSent();
    }
}
