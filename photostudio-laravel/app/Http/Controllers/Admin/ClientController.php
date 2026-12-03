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
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(first_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$needle])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$needle]));
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.clients._table', compact('clients'));
        }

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
