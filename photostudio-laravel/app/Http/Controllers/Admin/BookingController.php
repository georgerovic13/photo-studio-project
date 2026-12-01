<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\ClientNotification;
use App\Models\Package;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BookingController
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $packageFilter = (string) $request->query('package', '');
        $paymentStatus = (string) $request->query('payment', '');
        $search = trim((string) $request->query('q'));
        $date = (string) ($request->query('date') ?? $request->query('from', ''));
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';

        $bookings = Booking::query()
            ->with(['client', 'package' => fn ($query) => $query->withTrashed(), 'paymentSummary', 'payments'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($packageFilter === 'build_your_own', fn ($query) => $query->whereNull('package_id'))
            ->when($packageFilter !== '' && $packageFilter !== 'build_your_own', fn ($query) => $query->where('package_id', $packageFilter))
            ->when(
                in_array($paymentStatus, ['paid', 'partial', 'unpaid'], true),
                fn ($query) => $query->whereHas('paymentSummary', fn ($summary) => $summary->where('payment_status', $paymentStatus))
            )
            ->when($date !== '', function ($query) use ($date) {
                $day = Carbon::parse($date, config('app.timezone'));
                $dayStart = $day->copy()->startOfDay();
                $dayEnd = $day->copy()->endOfDay();

                $query->where(fn ($inner) => $inner
                    ->whereDate('session_date', $day->toDateString())
                    ->orWhereBetween('created_at', [$dayStart, $dayEnd]));
            })
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(booking_reference) LIKE ?', [$needle])
                    ->orWhereHas('client', fn ($client) => $client
                        ->whereRaw('LOWER(first_name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(last_name) LIKE ?', [$needle])
                        ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE ?", [$needle]))
                    ->orWhereHas('package', fn ($package) => $package->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$needle])));
            })
            ->when(
                $sort === 'oldest',
                fn ($query) => $query->orderBy('created_at')->orderBy('id'),
                fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')
            )
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.bookings._table', compact('bookings'));
        }

        $packages = Package::query()
            ->withTrashed()
            ->orderBy('name')
            ->get(['id', 'name', 'is_active', 'is_archived', 'deleted_at']);

        $counts = Booking::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.bookings.index', compact(
            'bookings',
            'packages',
            'status',
            'packageFilter',
            'paymentStatus',
            'search',
            'date',
            'sort',
            'counts'
        ));
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'client',
            'package' => fn ($query) => $query->withTrashed(),
            'package.services',
            'lineItems.service',
            'payments.recorder',
            'approver',
        ]);

        return view('admin.bookings.show', compact('booking'));
    }

    public function approve(Booking $booking, BookingService $bookings): \Illuminate\Http\RedirectResponse
    {
        $bookings->approve($booking, auth()->user());

        return back()->with('success', 'Booking '.$booking->booking_reference.' approved. '.$this->notificationSummary($booking, 'booking_approved'));
    }

    public function reject(Request $request, Booking $booking, BookingService $bookings): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $bookings->reject($booking, $request->user(), $data['reason'] ?? null);

        return back()->with('success', 'Booking rejected. '.$this->notificationSummary($booking, 'booking_rejected'));
    }

    public function reschedule(Request $request, Booking $booking, BookingService $bookings): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'reschedule_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $previousSession = $booking->session_label;
        $previousAlertCount = ClientNotification::query()
            ->where('booking_id', $booking->id)
            ->where('type', 'booking_rescheduled')
            ->count();
        $updated = $bookings->reschedule(
            $booking,
            $request->user(),
            $data['session_date'],
            $data['start_time'],
            $data['reschedule_notes'] ?? null,
        );

        if ($updated->session_label === $previousSession) {
            return back()->with('success', 'The booking already has that schedule; no changes or notifications were made.');
        }

        return back()->with(
            'success',
            'Booking rescheduled to '.$updated->session_label.'. '.$this->notificationSummary(
                $booking,
                'booking_rescheduled',
                $previousAlertCount,
            ),
        );
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookings): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $bookings->cancel($booking, $request->user(), $data['reason'] ?? null);

        return back()->with('success', 'Booking cancelled. The slot is available again. '.$this->notificationSummary($booking, 'booking_cancelled'));
    }

    public function complete(Booking $booking, BookingService $bookings): \Illuminate\Http\RedirectResponse
    {
        $bookings->complete($booking);

        return back()->with('success', 'Booking marked as completed.');
    }

    public function quote(Request $request, Booking $booking, BookingService $bookings): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'custom_quote_amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);

        $bookings->quote(
            $booking,
            $request->user(),
            (string) $data['custom_quote_amount'],
            (string) ($data['discount_amount'] ?? '0'),
        );

        return back()->with('success', 'Quotation sent. The booking is waiting for the client response.');
    }

    private function notificationSummary(
        Booking $booking,
        string $type,
        ?int $previousAlertCount = null,
    ): string
    {
        $alerts = ClientNotification::query()
            ->where('booking_id', $booking->id)
            ->where('type', $type);
        $inAppSaved = $previousAlertCount === null
            ? $alerts->exists()
            : $alerts->count() > $previousAlertCount;

        return $inAppSaved ? 'In-app alert saved.' : 'In-app alert could not be saved.';
    }
}
