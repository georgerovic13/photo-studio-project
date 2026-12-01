<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingReminder;
use App\Models\ClientNotification;

class ClientNotificationService
{
    public function create(
        Booking $booking,
        string $type,
        string $title,
        string $message,
        string $dedupeKey,
        ?BookingReminder $reminder = null,
    ): ClientNotification {
        return ClientNotification::query()->firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'client_id' => $booking->client_id,
                'booking_id' => $booking->id,
                'booking_reminder_id' => $reminder?->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ],
        );
    }
}
