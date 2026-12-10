<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ScheduleBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController
{
    public function index(): View
    {
        $blocks = ScheduleBlock::query()
            ->whereDate('block_date', '>=', today())
            ->orderBy('block_date')
            ->take(6)
            ->get();

        return view('admin.calendar.index', compact('blocks'));
    }

    public function events(Request $request): JsonResponse
    {
        $start = Carbon::parse($request->query('start', now()->startOfMonth()->toDateString()))->startOfDay();
        $end = Carbon::parse($request->query('end', now()->endOfMonth()->toDateString()))->endOfDay();

        $bookings = Booking::query()
            ->whereBetween('session_date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Quoted->value,
                BookingStatus::Approved->value,
                BookingStatus::Completed->value,
            ])
            ->with(['client', 'package' => fn ($query) => $query->withTrashed()])
            ->get()
            ->map(function (Booking $booking) {
                $colors = match ($booking->status) {
                    BookingStatus::Approved, BookingStatus::Completed => ['#1f7a5c', '#1a6850'],
                    BookingStatus::Pending => ['#c48a2c', '#a97624'],
                    BookingStatus::Quoted => ['#2b7a9b', '#236a87'],
                    default => ['#1f7a5c', '#1a6850'],
                };

                return [
                    'id' => 'booking-'.$booking->id,
                    'title' => ($booking->package?->name ?? 'Build Your Own').' · '.$booking->client->name,
                    'start' => $booking->session_date->format('Y-m-d').'T'.$booking->start_time,
                    'end' => $booking->session_date->format('Y-m-d').'T'.$booking->end_time,
                    'backgroundColor' => $colors[0],
                    'borderColor' => $colors[1],
                    'textColor' => '#ffffff',
                    'url' => route('admin.bookings.show', $booking),
                    'extendedProps' => [
                        'kind' => 'booking',
                        'reference' => $booking->booking_reference,
                        'status' => $booking->status->label(),
                        'time' => $booking->start_label.' – '.$booking->end_label,
                    ],
                ];
            });

        $blocks = ScheduleBlock::query()
            ->whereBetween('block_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->map(fn (ScheduleBlock $block) => [
                'id' => 'block-'.$block->id,
                'title' => 'Unavailable · '.($block->reason ?: 'Studio block'),
                'start' => $block->block_date->format('Y-m-d').'T'.$block->start_time,
                'end' => $block->block_date->format('Y-m-d').'T'.$block->end_time,
                'backgroundColor' => '#a9a39a',
                'borderColor' => '#8e887f',
                'textColor' => '#242320',
                'url' => route('admin.schedule-blocks.index'),
                'extendedProps' => [
                    'kind' => 'block',
                    'reason' => $block->reason,
                ],
            ]);

        return response()->json($bookings->concat($blocks)->values());
    }
}
