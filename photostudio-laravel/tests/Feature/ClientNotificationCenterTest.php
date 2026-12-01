<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ClientNotification;
use App\Services\ClientNotificationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientNotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_read_and_open_only_their_own_notifications(): void
    {
        $client = User::factory()->create();
        $otherClient = User::factory()->create();
        $booking = Booking::factory()->create(['client_id' => $client->id]);
        $otherBooking = Booking::factory()->create(['client_id' => $otherClient->id]);
        $notifications = app(ClientNotificationService::class);
        $notification = $notifications->create(
            $booking,
            'booking_approved',
            'Booking approved',
            'Your session has been approved.',
            'test:client:approved',
        );
        $otherNotification = $notifications->create(
            $otherBooking,
            'booking_approved',
            'Private update',
            'This belongs to another client.',
            'test:other:approved',
        );

        $this->actingAs($client)
            ->get(route('client.alerts.index'))
            ->assertOk()
            ->assertSee('Your session has been approved.')
            ->assertSee('Open notification center')
            ->assertSee('aria-label="Notifications', false)
            ->assertDontSee('This belongs to another client.');

        $this->actingAs($otherClient)
            ->post(route('client.alerts.open', $notification))
            ->assertNotFound();

        $this->actingAs($client)
            ->post(route('client.alerts.open', $notification))
            ->assertRedirect(route('client.bookings.show', $booking));

        $this->assertTrue($notification->fresh()->is_read);
        $this->assertFalse($otherNotification->fresh()->is_read);
    }

    public function test_client_can_mark_all_notifications_read(): void
    {
        $client = User::factory()->create();
        $booking = Booking::factory()->create(['client_id' => $client->id]);
        $notification = ClientNotification::query()->create([
            'client_id' => $client->id,
            'booking_id' => $booking->id,
            'type' => 'booking_approved',
            'title' => 'Booking approved',
            'message' => 'Your booking is approved.',
            'dedupe_key' => 'test:mark-all',
        ]);

        $this->actingAs($client)
            ->post(route('client.alerts.read-all'))
            ->assertRedirect();

        $this->assertTrue($notification->fresh()->is_read);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_client_can_mark_one_notification_read(): void
    {
        $client = User::factory()->create();
        $booking = Booking::factory()->create(['client_id' => $client->id]);
        $notification = ClientNotification::query()->create([
            'client_id' => $client->id,
            'booking_id' => $booking->id,
            'type' => 'booking_approved',
            'title' => 'Booking approved',
            'message' => 'Your booking is approved.',
            'dedupe_key' => 'test:mark-one',
        ]);

        $this->actingAs($client)
            ->patch(route('client.alerts.read', $notification))
            ->assertRedirect();

        $this->assertTrue($notification->fresh()->is_read);
    }
}
