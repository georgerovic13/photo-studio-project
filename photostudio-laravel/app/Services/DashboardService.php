<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function adminOverview(): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $pending = Booking::query()->where('status', BookingStatus::Pending->value)->count();
        $quoted = Booking::query()->where('status', BookingStatus::Quoted->value)->count();
        $todaySessions = Booking::query()
            ->whereDate('session_date', today())
            ->whereIn('status', [BookingStatus::Approved->value, BookingStatus::Completed->value])
            ->with(['client', 'package'])
            ->orderBy('start_time')
            ->get();

        $monthRevenue = Payment::query()
            ->where('status', PaymentStatus::Confirmed->value)
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $monthBookings = Booking::query()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $activeClients = User::query()->clients()->count();

        $revenueSeries = collect(range(5, 0))->map(function (int $offset) {
            $month = now()->copy()->subMonths($offset);
            $total = Payment::query()
                ->where('status', PaymentStatus::Confirmed->value)
                ->whereBetween('payment_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
                ->sum('amount');

            return [
                'label' => $month->format('M'),
                'value' => (float) $total,
            ];
        });

        $topPackages = Package::query()
            ->withCount('bookings')
            ->orderByDesc('bookings_count')
            ->take(4)
            ->get();

        $recent = Booking::query()
            ->with(['client', 'package'])
            ->latest()
            ->take(6)
            ->get();

        $pendingPayments = Booking::query()
            ->whereIn('status', [BookingStatus::Approved->value, BookingStatus::Completed->value])
            ->whereRaw("(SELECT COALESCE(SUM(amount),0) FROM payments WHERE payments.booking_id = bookings.id AND payments.status = 'confirmed') < bookings.total_amount")
            ->count();

        return [
            'pending' => $pending,
            'quoted' => $quoted,
            'todaySessions' => $todaySessions,
            'monthRevenue' => (string) $monthRevenue,
            'monthBookings' => $monthBookings,
            'activeClients' => $activeClients,
            'revenueSeries' => $revenueSeries,
            'topPackages' => $topPackages,
            'recentBookings' => $recent,
            'pendingPayments' => $pendingPayments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function clientOverview(User $user): array
    {
        $bookings = Booking::query()
            ->where('client_id', $user->id)
            ->with(['package', 'payments', 'paymentSummary']);

        $upcoming = (clone $bookings)
            ->upcoming()
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->first();

        $pending = (clone $bookings)->where('status', BookingStatus::Pending->value)->count();
        $quoted = (clone $bookings)->where('status', BookingStatus::Quoted->value)->count();

        $confirmedPaid = Payment::query()
            ->whereIn('booking_id', (clone $bookings)->select('id'))
            ->where('status', PaymentStatus::Confirmed->value)
            ->sum('amount');

        $totalValue = (clone $bookings)
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value])
            ->sum('total_amount');

        $balance = max(0, (float) $totalValue - (float) $confirmedPaid);

        return [
            'upcoming' => $upcoming,
            'pending' => $pending,
            'quoted' => $quoted,
            'balance' => cents_to_money(money_to_cents($balance)),
            'totalBookings' => (clone $bookings)->count(),
            'recentBookings' => (clone $bookings)->latest()->take(4)->get(),
            'nextSession' => $upcoming,
        ];
    }

    /**
     * @return array<int, array{label:string, value:float}>
     */
    public function revenueSeries(int $months = 6): array
    {
        return collect(range($months - 1, 0))->map(function (int $offset) {
            $month = now()->copy()->subMonths($offset);

            return [
                'label' => $month->format('M'),
                'value' => (float) Payment::query()
                    ->where('status', PaymentStatus::Confirmed->value)
                    ->whereBetween('payment_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
                    ->sum('amount'),
            ];
        })->all();
    }
}
