@extends('layouts.client')

@section('title', 'My bookings · Lumen Studio')

@section('content')
    @php
        $statusOptions = [
            '' => ['All', $counts->sum()],
            'pending' => ['Pending', $counts['pending'] ?? 0],
            'quoted' => ['Quoted', $counts['quoted'] ?? 0],
            'approved' => ['Approved', $counts['approved'] ?? 0],
            'completed' => ['Completed', $counts['completed'] ?? 0],
            'cancelled' => ['Cancelled', $counts['cancelled'] ?? 0],
            'rejected' => ['Rejected', $counts['rejected'] ?? 0],
        ];
    @endphp

    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">Your sessions</div>
                <h1>Bookings</h1>
                <p>Every request, quotation, approval, and payment in one running history.</p>
            </div>
            <div class="page-actions">
                <a class="btn btn-primary" href="{{ route('client.bookings.create') }}"><i class="bi bi-plus-lg"></i> New booking</a>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($statusOptions as $value => [$label, $count])
                <a class="pill-link {{ $status === $value ? 'active' : '' }}" href="{{ route('client.bookings.index', array_filter(['status' => $value, 'scope' => $scope, 'q' => $search])) }}">
                    {{ $label }} <span class="count">{{ $count }}</span>
                </a>
            @endforeach
        </div>

        <div class="surface">
            <div class="surface-header flex-wrap gap-2">
                <form class="filter-bar flex-grow-1" method="GET" action="{{ route('client.bookings.index') }}" role="search">
                    @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
                    <div class="input-icon">
                        <i class="bi bi-search"></i>
                        <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Search reference or package…" aria-label="Search my bookings">
                    </div>
                    <select class="form-select" name="scope" style="max-width:150px;" aria-label="Booking scope" onchange="this.form.submit()">
                        <option value="all" @selected($scope === 'all')>All dates</option>
                        <option value="upcoming" @selected($scope === 'upcoming')>Upcoming</option>
                        <option value="past" @selected($scope === 'past')>Past</option>
                    </select>
                    <button class="btn btn-soft btn-sm" type="submit">Filter</button>
                    @if ($search !== '' || $scope !== 'all')
                        <a class="btn btn-ghost btn-sm" href="{{ route('client.bookings.index', $status !== '' ? ['status' => $status] : []) }}">Reset</a>
                    @endif
                </form>
                <span class="small text-muted-ink">{{ $bookings->total() }} total</span>
            </div>

            @if ($bookings->isEmpty())
                <x-empty-state icon="calendar2-week" title="No bookings in this view">
                    Try another filter, or start a new request. Every pending request is free to submit.
                    <div class="mt-3"><a class="btn btn-primary btn-sm" href="{{ route('client.bookings.create') }}">Plan a session</a></div>
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table data-table align-middle responsive-table">
                        <thead>
                            <tr>
                                <th>Session</th>
                                <th>Reference</th>
                                <th>Date &amp; time</th>
                                <th>Status</th>
                                <th style="min-width:150px;">Payment</th>
                                <th class="text-end">Total</th>
                                <th style="width:44px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                <tr>
                                    <td data-label="Session" data-mobile-order="key">
                                        <a class="cell-title" href="{{ route('client.bookings.show', $booking) }}">{{ $booking->package?->name ?? 'Build Your Own' }}</a>
                                        <span class="cell-sub">{{ $booking->booking_type->label() }} · {{ $booking->formatted_duration }}</span>
                                    </td>
                                    <td data-label="Reference" data-mobile-wrap="reference"><span class="font-monospace" style="font-size:.78rem;">{{ $booking->booking_reference }}</span></td>
                                    <td data-label="Date &amp; Time" data-mobile-nowrap>
                                        <div class="fw-semibold">{{ $booking->session_date->format('M j, Y') }}</div>
                                        <span class="cell-sub">{{ $booking->start_label }} – {{ $booking->end_label }}</span>
                                    </td>
                                    <td data-label="Status" data-mobile-order="status"><x-status-badge :status="$booking->status" /></td>
                                    <td data-label="Payment">
                                        <x-payment-progress :paid="$booking->confirmed_paid" :total="$booking->total_amount" :show-labels="false" />
                                        <span class="cell-sub">{{ $booking->confirmed_paid > 0 ? peso($booking->confirmed_paid).' paid' : 'No payment recorded' }}</span>
                                    </td>
                                    <td class="text-end" data-label="Total" data-mobile-nowrap>
                                        <div class="fw-semibold">{{ peso($booking->total_amount) }}</div>
                                        <span class="cell-sub">{{ peso($booking->balance) }} due</span>
                                    </td>
                                    <td class="text-end" data-label="Actions" data-mobile-order="actions">
                                        <a class="btn btn-ghost btn-icon btn-xs" href="{{ route('client.bookings.show', $booking) }}" aria-label="Open {{ $booking->booking_reference }}">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-top">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
