<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'all');

        $clients = User::query()
            ->clients()
            ->withCount('bookings')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('first_name', 'ilike', '%'.$search.'%')
                ->orWhere('last_name', 'ilike', '%'.$search.'%')
                ->orWhere('email', 'ilike', '%'.$search.'%')
                ->orWhere('phone', 'ilike', '%'.$search.'%')))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.clients.index', compact('clients', 'search', 'status'));
    }

    public function show(User $client): View
    {
        abort_unless($client->isClient(), 404);

        $client->load([
            'bookings' => fn ($query) => $query->with(['package', 'payments'])->latest('session_date'),
        ]);

        $confirmed = $client->bookings
            ->flatMap(fn ($booking) => $booking->payments)
            ->where('status', PaymentStatus::Confirmed)
            ->sum('amount');

        $stats = [
            'bookings' => $client->bookings->count(),
            'upcoming' => $client->bookings->filter(fn ($booking) => $booking->session_date->gte(today()) && ! in_array($booking->status, [\App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::Rejected, \App\Enums\BookingStatus::Completed], true))->count(),
            'spent' => cents_to_money(money_to_cents($confirmed)),
        ];

        return view('admin.clients.show', compact('client', 'stats'));
    }
}
