<?php

namespace App\Http\Controllers\Client;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\StudioSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with(['package', 'payments' => fn ($query) => $query->orderByDesc('payment_date')])
            ->whereNotIn('status', ['rejected'])
            ->orderByDesc('session_date')
            ->paginate(8);

        $confirmed = $request->user()->bookings()
            ->whereHas('payments', fn ($query) => $query->where('status', PaymentStatus::Confirmed->value))
            ->withSum(['payments as confirmed_total' => fn ($query) => $query->where('status', PaymentStatus::Confirmed->value)], 'amount')
            ->get();

        $totalPaid = $confirmed->sum('confirmed_total');
        $totalValue = $request->user()->bookings()
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->sum('total_amount');

        $totals = [
            'paid' => cents_to_money(money_to_cents($totalPaid)),
            'balance' => cents_to_money(money_to_cents(max(0, (float) $totalValue - (float) $totalPaid))),
        ];

        return view('client.payments.index', compact('bookings', 'totals'));
    }

    public function show(Request $request, Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'client',
            'package' => fn ($query) => $query->withTrashed(),
            'payments' => fn ($query) => $query->with('recorder')->orderByDesc('payment_date')->orderByDesc('id'),
            'lineItems',
        ]);

        $totalAmount = (float) $booking->total_amount;
        $totalPaid = (float) $booking->confirmed_paid;
        $remainingBalance = (float) $booking->balance;
        $downpaymentRequired = (float) $booking->downpayment_required;
        $downpaymentPercent = (int) StudioSetting::get('downpayment_percent', 30);
        $progressPercent = $totalAmount > 0
            ? (int) min(100, max(0, round(($totalPaid / $totalAmount) * 100)))
            : 0;

        if ($request->ajax()) {
            return view('client.payments._details_modal_body', compact(
                'booking',
                'totalAmount',
                'totalPaid',
                'remainingBalance',
                'downpaymentRequired',
                'downpaymentPercent',
                'progressPercent'
            ));
        }

        return view('client.payments.show', compact('booking'));
    }
}
