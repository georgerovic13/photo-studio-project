<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\StudioSetting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TextBeeSmsNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    private Carbon $validDate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        config()->set('services.textbee.api_key', 'txb_test_key');
        config()->set('services.textbee.device_id', 'device_123');
        config()->set('services.textbee.base_url', 'https://api.textbee.dev/api/v1');

        $this->admin = User::factory()->admin()->create();
        $this->client = User::factory()->create([
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'phone' => '09185550200',
        ]);

        $this->validDate = Carbon::today()->addDays(7);
        while (! in_array($this->validDate->dayOfWeek, StudioSetting::availableDays(), true)) {
            $this->validDate->addDay();
        }
    }

    public function test_sms_is_sent_when_booking_is_approved_rescheduled_cancelled_and_completed(): void
    {
        Http::fake([
            'https://api.textbee.dev/api/v1/gateway/devices/device_123/send-sms' => Http::response(['success' => true], 200),
        ]);

        $package = Package::factory()->create(['duration_minutes' => 60]);
        $booking = Booking::factory()->create([
            'booking_reference' => 'PS-20261205-SMS1',
            'client_id' => $this->client->id,
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Pending,
        ]);

        // 1. Approved
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.approve', $booking))
            ->assertRedirect();

        // 2. Rescheduled
        $nextDate = $this->validDate->copy()->addDay();
        while (! in_array($nextDate->dayOfWeek, StudioSetting::availableDays(), true)) {
            $nextDate->addDay();
        }
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.reschedule', $booking), [
                'session_date' => $nextDate->toDateString(),
                'start_time' => '14:00',
            ])
            ->assertRedirect();

        // 3. Completed
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.complete', $booking))
            ->assertRedirect();

        // 4. Cancelled (on a separate pending booking)
        $cancelBooking = Booking::factory()->create([
            'booking_reference' => 'PS-20261205-SMS2',
            'client_id' => $this->client->id,
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Pending,
        ]);
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.cancel', $cancelBooking), ['reason' => 'Client requested'])
            ->assertRedirect();

        Http::assertSentCount(4);

        Http::assertSent(fn (Request $request) => $request->hasHeader('x-api-key', 'txb_test_key')
            && $request['recipients'] === ['+639185550200']
            && str_contains($request['message'], 'PS-20261205-SMS1')
            && str_contains($request['message'], 'APPROVED'));

        Http::assertSent(fn (Request $request) => $request['recipients'] === ['+639185550200']
            && str_contains($request['message'], 'PS-20261205-SMS1')
            && str_contains($request['message'], 'RESCHEDULED'));

        Http::assertSent(fn (Request $request) => $request['recipients'] === ['+639185550200']
            && str_contains($request['message'], 'PS-20261205-SMS1')
            && str_contains($request['message'], 'COMPLETED'));

        Http::assertSent(fn (Request $request) => $request['recipients'] === ['+639185550200']
            && str_contains($request['message'], 'PS-20261205-SMS2')
            && str_contains($request['message'], 'CANCELLED'));

        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $booking->id,
            'recipient' => '+639185550200',
            'event' => 'approved',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $cancelBooking->id,
            'recipient' => '+639185550200',
            'event' => 'cancelled',
            'status' => 'sent',
        ]);
    }

    public function test_sms_failure_or_missing_device_id_does_not_break_booking_status_changes(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'Gateway error'], 500),
        ]);

        $package = Package::factory()->create(['duration_minutes' => 60]);
        $booking = Booking::factory()->create([
            'booking_reference' => 'PS-20261205-FAIL',
            'client_id' => $this->client->id,
            'package_id' => $package->id,
            'session_date' => $this->validDate->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'duration_minutes' => 60,
            'status' => BookingStatus::Pending,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.approve', $booking))
            ->assertRedirect();

        $this->assertSame(BookingStatus::Approved, $booking->fresh()->status);

        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $booking->id,
            'event' => 'approved',
            'status' => 'failed',
            'response_status' => 500,
        ]);

        config()->set('services.textbee.device_id', '');
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.complete', $booking))
            ->assertRedirect();

        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);

        $this->assertDatabaseHas('sms_logs', [
            'booking_id' => $booking->id,
            'event' => 'completed',
            'status' => 'failed',
        ]);

        // Admin SMS Logs page renders Sent/Failed filters and sidebar link above Studio settings
        $pageResponse = $this->actingAs($this->admin)->get(route('admin.sms-logs.index'));
        $pageResponse->assertOk();
        $pageResponse->assertSeeInOrder(['SMS logs', 'Studio settings']);
        $pageResponse->assertSee('PS-20261205-FAIL');
        $pageResponse->assertSee('Failed');

        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.sms-logs.index', ['status' => 'sent', 'q' => 'PS-20261205-FAIL']))
            ->assertOk()
            ->assertSee('No SMS logs found.');
    }
}
