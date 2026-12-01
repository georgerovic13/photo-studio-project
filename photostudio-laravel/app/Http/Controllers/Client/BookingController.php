<?php

namespace App\Http\Controllers\Client;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Service;
use App\Models\StudioSetting;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q'));
        $scope = (string) $request->query('scope', 'all');

        $bookings = $request->user()->bookings()
            ->with(['package', 'payments', 'paymentSummary'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($scope === 'upcoming', fn ($query) => $query->upcoming())
            ->when($scope === 'past', fn ($query) => $query->whereDate('session_date', '<', today()))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('booking_reference', 'ilike', '%'.$search.'%')
                ->orWhereHas('package', fn ($package) => $package->where('name', 'ilike', '%'.$search.'%'))))
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->paginate(8)
            ->withQueryString();

        $counts = $request->user()->bookings()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('client.bookings.index', compact('bookings', 'status', 'search', 'scope', 'counts'));
    }

    public function create(Request $request): View
    {
        abort_if($request->user()->isAdmin(), 403, 'Administrators manage bookings from the studio dashboard.');

        $packages = Package::query()->active()->with('services')->orderBy('price')->get();
        $services = Service::query()->active()->orderBy('category')->orderBy('name')->get();

        $wizard = [
            'packages' => $packages->map(fn (Package $package) => [
                'id' => $package->id,
                'name' => $package->name,
                'price' => (float) $package->price,
                'duration' => $package->duration_minutes,
                'inclusions' => $package->services->map(fn (Service $service) => [
                    'name' => $service->name,
                    'quantity' => $service->pivot->included_quantity,
                ])->values(),
            ])->values(),
            'services' => $services->mapWithKeys(fn (Service $service) => [
                $service->id => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'category' => $service->category,
                    'price' => (float) $service->price,
                    'duration' => $service->duration_minutes,
                    'max' => $service->max_quantity,
                ],
            ]),
            'settings' => [
                'open' => StudioSetting::get('business_open_time', '09:00'),
                'close' => StudioSetting::get('business_close_time', '18:00'),
                'interval' => (int) StudioSetting::get('slot_interval_minutes', 30),
                'lead' => (int) StudioSetting::get('min_lead_days', 2),
                'advance' => (int) StudioSetting::get('max_advance_days', 120),
                'downpayment' => (int) StudioSetting::get('downpayment_percent', 30),
                'availableDays' => StudioSetting::availableDays(),
            ],
            'defaults' => [
                'date' => now()->addDays((int) StudioSetting::get('min_lead_days', 2))->toDateString(),
            ],
        ];

        return view('client.bookings.create', compact('packages', 'services', 'wizard'));
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 403);

        $booking = $bookings->create($request->user(), $request->validated());

        return redirect()
            ->route('client.bookings.show', $booking)
            ->with('success', 'Booking request submitted. Your reference is '.$booking->booking_reference.'.');
    }

    public function quote(Request $request, PricingService $pricing): JsonResponse
    {
        abort_if($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'booking_type' => ['required', 'in:as_is,custom,build_your_own'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', 'min:0', 'max:20'],
        ]);

        $type = BookingType::from($data['booking_type']);
        $package = filled($data['package_id'] ?? null) ? Package::find($data['package_id']) : null;
        $quote = $pricing->quote($type, $package, $data['services'] ?? []);

        return response()->json([
            'subtotal' => $quote['subtotal'],
            'total_amount' => $quote['total_amount'],
            'total_formatted' => peso($quote['total_amount']),
            'duration_minutes' => $quote['duration_minutes'],
            'duration_formatted' => format_duration($quote['duration_minutes']),
            'downpayment' => $pricing->downpayment($quote['total_amount']),
            'downpayment_formatted' => peso($pricing->downpayment($quote['total_amount'])),
            'lines' => $quote['line_items'],
        ]);
    }

    public function availability(Request $request, ScheduleService $schedule): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'duration' => ['required', 'integer', 'min:30', 'max:1440'],
        ]);

        return response()->json(
            $schedule->slotsForDate(Carbon::parse($data['date']), (int) $data['duration'])
        );
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'client',
            'package' => fn ($query) => $query->withTrashed(),
            'package.services',
            'lineItems.service',
            'payments.recorder',
            'approver',
        ]);

        return view('client.bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('view', $booking);

        $reason = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ])['reason'] ?? null;

        $bookings->cancel($booking, $request->user(), $reason);

        return back()->with('success', 'Booking '.$booking->booking_reference.' was cancelled and the slot released.');
    }

    public function acceptQuote(Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('respondToQuote', $booking);

        $bookings->acceptQuote($booking);

        return back()->with('success', 'Quotation accepted. Your booking is back in the review queue.');
    }

    public function declineQuote(Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('respondToQuote', $booking);

        $bookings->declineQuote($booking);

        return back()->with('success', 'Quotation declined. This booking has been cancelled.');
    }
}
