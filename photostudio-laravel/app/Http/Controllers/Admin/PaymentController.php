<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\StudioSetting;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q'));
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'recent';

        $classificationMap = [
            'partial' => 'partial',
            'complete' => 'paid',
            'paid' => 'paid',
            'unpaid' => 'unpaid',
            'none' => 'unpaid',
        ];
        $summaryStatus = $classificationMap[$status] ?? null;

        $payments = Payment::query()
            ->with(['booking.client', 'booking.package' => fn ($query) => $query->withTrashed(), 'recorder'])
            ->when(
                $summaryStatus !== null,
                fn ($query) => $query->whereHas('booking.paymentSummary', fn ($summary) => $summary->where('payment_status', $summaryStatus))
            )
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(fn ($inner) => $inner
                    ->whereRaw("LOWER(COALESCE(reference_no, '')) LIKE ?", [$needle])
                    ->orWhereHas('booking', fn ($booking) => $booking
                        ->whereRaw('LOWER(booking_reference) LIKE ?', [$needle])
                        ->orWhereHas('client', fn ($client) => $client
                            ->whereRaw('LOWER(first_name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$needle])
                            ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$needle]))));
            })
            ->when(
                $sort === 'oldest',
                fn ($query) => $query->orderBy('payment_date')->orderBy('created_at')->orderBy('id'),
                fn ($query) => $query->orderByDesc('payment_date')->orderByDesc('created_at')->orderByDesc('id')
            )
            ->paginate(12)
            ->withQueryString();

        $outstandingCents = Booking::query()
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value])
            ->with('paymentSummary')
            ->get(['id', 'total_amount'])
            ->sum(function (Booking $booking) {
                $totalCents = money_to_cents($booking->total_amount);
                $confirmedCents = money_to_cents($booking->paymentSummary?->confirmed_amount ?? 0);

                return max(0, $totalCents - $confirmedCents);
            });

        $stats = [
            'confirmed' => Payment::query()->where('status', PaymentStatus::Confirmed->value)->sum('amount'),
            'pending' => cents_to_money($outstandingCents),
            'this_month' => Payment::query()
                ->where('status', PaymentStatus::Confirmed->value)
                ->whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('amount'),
        ];

        if ($request->ajax()) {
            return view('admin.payments._table', compact('payments', 'stats'));
        }

        $activeBookings = Booking::query()
            ->with('client')
            ->whereIn('status', ['pending', 'quoted', 'approved', 'completed'])
            ->orderByDesc('session_date')
            ->get();

        $downpaymentPercent = StudioSetting::get('downpayment_percent', 30);

        return view('admin.payments.index', compact('payments', 'status', 'search', 'sort', 'activeBookings', 'stats', 'downpaymentPercent'));
    }

    public function store(StorePaymentRequest $request, PaymentService $payments): RedirectResponse
    {
        $booking = Booking::query()->findOrFail($request->validated('booking_id'));

        $payment = $payments->record($booking, $request->user(), $request->validated());

        return back()->with('success', peso($payment->amount).' recorded for '.$booking->booking_reference.'.');
    }

    public function confirm(Payment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->confirm($payment);

        return back()->with('success', 'Payment confirmed and the client notified.');
    }

    public function reject(Payment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->reject($payment);

        return back()->with('success', 'Payment marked as rejected.');
    }

    public function refund(Payment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->refund($payment);

        return back()->with('success', 'Payment marked as refunded and excluded from totals.');
    }
}
