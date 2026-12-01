<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $booking->client_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->client_id === $user->id
            && $booking->isCancellableByClient();
    }

    public function respondToQuote(User $user, Booking $booking): bool
    {
        return $booking->client_id === $user->id
            && $booking->status === BookingStatus::Quoted;
    }
}
