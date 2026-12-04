<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Service;
use App\Models\StudioSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private Carbon $validDate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\SettingSeeder::class);

        $this->client = User::factory()->create();

        // Find a valid open date 7 days ahead (Mon-Sat)
        $this->validDate = Carbon::today()->addDays(7);
        while (! in_array($this->validDate->dayOfWeek, StudioSetting::availableDays(), true)) {
            $this->validDate->addDay();
        }
    }

    public function test_client_can_create_as_is_booking(): void
    {
        $package = Package::factory()->create([
            'price' => 3500.00,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $service = Service::factory()->create([
            'price' => 250.00,
            'duration_minutes' => 0,
            'is_active' => true,
        ]);

        $package->services()->attach($service->id, ['included_quantity' => 10]);

        $response = $this->actingAs($this->client)->post(route('client.bookings.store'), [
            'booking_type' => BookingType::AsIs->value,
            'package_id' => $package->id,
            'session_date' => $this->validDate->format('Y-m-d'),
            'start_time' => '10:00',
            'preferences' => [
                'theme' => 'Clean Studio Portrait',
                'backdrop' => 'White Seamless',
            ],
            'special_requests' => 'First time in studio.',
        ]);

        $response->assertSessionHasNoErrors();
        $booking = Booking::query()->where('client_id', $this->client->id)->first();
        $this->assertNotNull($booking);

        $response->assertRedirect(route('client.bookings.show', $booking));

        $this->assertEquals(BookingStatus::Pending, $booking->status);
        $this->assertEquals('3500.00', $booking->total_amount);
        $this->assertEquals('1050.00', $booking->downpayment_required); // 30% of 3500
        $this->assertEquals(60, $booking->duration_minutes);
        $this->assertEquals('11:00:00', $booking->end_time);

        // Check snapshot line items
        $this->assertCount(1, $booking->lineItems);
        $this->assertTrue($booking->lineItems->first()->is_package_inclusion);
        $this->assertEquals('0.00', $booking->lineItems->first()->line_total);
    }

    public function test_client_can_create_customized_booking_with_add_ons(): void
    {
        $package = Package::factory()->create([
            'price' => 7500.00,
            'duration_minutes' => 120,
            'is_active' => true,
        ]);

        $addOn = Service::factory()->create([
            'price' => 2500.00,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->client)->post(route('client.bookings.store'), [
            'booking_type' => BookingType::Custom->value,
            'package_id' => $package->id,
            'services' => [
                $addOn->id => 1,
            ],
            'session_date' => $this->validDate->format('Y-m-d'),
            'start_time' => '10:00',
        ]);

        $response->assertSessionHasNoErrors();
        $booking = Booking::query()->where('client_id', $this->client->id)->first();

        $this->assertEquals('10000.00', $booking->total_amount); // 7500 + 2500
        $this->assertEquals(165, $booking->duration_minutes); // 120 + 45
        $this->assertEquals('12:45:00', $booking->end_time);

        $line = $booking->lineItems->where('service_id', $addOn->id)->first();
        $this->assertNotNull($line);
        $this->assertFalse($line->is_package_inclusion);
        $this->assertEquals('2500.00', $line->line_total);
    }

    public function test_client_cannot_book_a_slot_reserved_by_an_existing_booking(): void
    {
        $package = Package::factory()->create([
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
        $extra = Service::factory()->create([
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $this->actingAs($this->client)->post(route('client.bookings.store'), [
            'booking_type' => BookingType::AsIs->value,
            'package_id' => $package->id,
            'session_date' => $this->validDate->format('Y-m-d'),
            'start_time' => '10:00',
        ])->assertSessionHasNoErrors();

        $response = $this->actingAs($this->client)->post(route('client.bookings.store'), [
            'booking_type' => BookingType::Custom->value,
            'package_id' => $package->id,
            'services' => [$extra->id => 1],
            'session_date' => $this->validDate->format('Y-m-d'),
            'start_time' => '10:30',
        ]);

        $response->assertSessionHasErrors('start_time');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_client_can_create_build_your_own_booking(): void
    {
        $service1 = Service::factory()->create([
            'price' => 1500.00,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $service2 = Service::factory()->create([
            'price' => 850.00,
            'duration_minutes' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->client)->post(route('client.bookings.store'), [
            'booking_type' => BookingType::BuildYourOwn->value,
            'services' => [
                $service1->id => 1,
                $service2->id => 2,
            ],
            'session_date' => $this->validDate->format('Y-m-d'),
            'start_time' => '14:00',
        ]);

        $response->assertSessionHasNoErrors();
        $booking = Booking::query()->where('client_id', $this->client->id)->first();

        // 1500 + (850 * 2) = 3200
        $this->assertEquals('3200.00', $booking->total_amount);
        $this->assertNull($booking->package_id);
    }

    public function test_client_cannot_view_another_clients_booking(): void
    {
        $otherClient = User::factory()->create();
        $otherBooking = Booking::factory()->create(['client_id' => $otherClient->id]);

        $response = $this->actingAs($this->client)->get(route('client.bookings.show', $otherBooking));

        $response->assertStatus(403);
    }

    public function test_client_can_cancel_eligible_booking(): void
    {
        $booking = Booking::factory()->create([
            'client_id' => $this->client->id,
            'session_date' => Carbon::today()->addDays(10)->toDateString(),
            'start_time' => '10:00:00',
            'status' => BookingStatus::Pending,
        ]);

        $response = $this->actingAs($this->client)->patch(route('client.bookings.cancel', $booking), [
            'reason' => 'Schedule conflict on my end.',
        ]);

        $response->assertRedirect();
        $this->assertEquals(BookingStatus::Cancelled, $booking->fresh()->status);
    }
}
