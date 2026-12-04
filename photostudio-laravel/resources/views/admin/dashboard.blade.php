@extends('layouts.admin')

@section('title', 'Studio dashboard · Lumen Studio')
@section('topbar', 'Dashboard')

@section('content')
    @php
        $maxRevenue = max(1, (float) $revenueSeries->max('value'));
        $todayCount = $todaySessions->count();
    @endphp

    <div class="page-heading">
        <div>
            <div class="eyebrow mb-2">{{ now()->format('l, F j') }}</div>
            <h1>Studio overview</h1>
            <p>What needs attention, what is booked, and how the month is tracking.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-outline-ink" href="{{ route('admin.calendar.index') }}"><i class="bi bi-calendar3"></i> Calendar</a>
            <a class="btn btn-primary" href="{{ route('admin.bookings.index', ['status' => 'pending']) }}">
                <i class="bi bi-inbox"></i> Review queue
                @if ($pending > 0)<span class="badge text-bg-light ms-1">{{ $pending }}</span>@endif
            </a>
        </div>
    </div>

    @if ($pending > 0 || $quoted > 0)
        <div class="tip-banner mb-4">
            <i class="bi bi-lightning-charge"></i>
            <div class="flex-grow-1">
                <strong>{{ $pending }} request{{ $pending === 1 ? '' : 's' }}</strong> waiting for review
                @if ($quoted > 0) · <strong>{{ $quoted }}</strong> quotation{{ $quoted === 1 ? '' : 's' }} waiting on the client @endif
                <div class="small text-muted-ink">Approving a request reserves the slot and emails the client automatically.</div>
            </div>
            <a class="btn btn-soft btn-sm align-self-center" href="{{ route('admin.bookings.index') }}">Open bookings</a>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Pending review" :value="$pending" hint="Requests awaiting a decision" icon="hourglass-split" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="This month's revenue" :value="peso($monthRevenue)" hint="Confirmed payments only" icon="cash-stack" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Bookings this month" :value="$monthBookings" hint="{{ $pendingPayments }} active booking{{ $pendingPayments === 1 ? '' : 's' }} with a balance" icon="journal-check" variant="info" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Active clients" :value="$activeClients" hint="{{ $todayCount }} session{{ $todayCount === 1 ? '' : 's' }} today" icon="people" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="surface h-100">
                <div class="surface-header">
                    <div>
                        <h2>Confirmed revenue</h2>
                        <div class="small text-muted-ink">Last six months</div>
                    </div>
                    <span class="badge badge-soft">{{ peso($monthRevenue) }} this month</span>
                </div>
                <div class="surface-body">
                    <div class="chart-bars">
                        @foreach ($revenueSeries as $point)
                            @php($height = max(2, round(((float) $point['value'] / $maxRevenue) * 100)))
                            <div class="chart-col" title="{{ $point['label'] }}: {{ peso($point['value']) }}">
                                <div class="chart-bar" style="height: {{ $height }}%;"></div>
                                <span class="chart-label">{{ $point['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top small text-muted-ink">
                        <span><i class="bi bi-info-circle me-1"></i>Revenue counts confirmed offline payments by payment date.</span>
                        <a class="fw-semibold" href="{{ route('admin.payments.index') }}">Payments <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="surface h-100">
                <div class="surface-header">
                    <h2>Today's sessions</h2>
                    <span class="badge badge-soft">{{ $todayCount }}</span>
                </div>
                @if ($todaySessions->isEmpty())
                    <div class="surface-body">
                        <div class="empty-state py-4">
                            <span class="empty-icon" style="width:2.8rem;height:2.8rem;font-size:1.2rem;"><i class="bi bi-sun"></i></span>
                            <h3 style="font-size:1.05rem;">No sessions today</h3>
                            <p class="mb-0">The studio is clear. Use the calendar to plan the week.</p>
                        </div>
                    </div>
                @else
                    <div class="surface-body py-2">
                        @foreach ($todaySessions as $session)
                            <div class="activity-row">
                                <span class="activity-icon"><i class="bi bi-camera"></i></span>
                                <div class="activity-main">
                                    <div class="activity-title">{{ $session->client->name }}</div>
                                    <div class="activity-meta">{{ $session->start_label }} – {{ $session->end_label }} · {{ $session->package?->name ?? 'Build Your Own' }}</div>
                                </div>
                                <a class="btn btn-ghost btn-icon btn-xs" href="{{ route('admin.bookings.show', $session) }}" aria-label="Open session"><i class="bi bi-chevron-right"></i></a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="surface">
                <div class="surface-header">
                    <h2>Recent booking requests</h2>
                    <a class="btn btn-ghost btn-xs" href="{{ route('admin.bookings.index') }}">All bookings <i class="bi bi-arrow-right"></i></a>
                </div>

                @if ($recentBookings->isEmpty())
                    <x-empty-state icon="journal-plus" title="No requests yet">
                        Client requests will appear here as soon as they submit a booking.
                    </x-empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table data-table responsive-table">
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Session</th>
                                    <th>Status</th>
                                    <th class="text-end">Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentBookings as $booking)
                                    <tr>
                                        <td data-label="Client" data-mobile-order="key">
                                            <a class="cell-title" href="{{ route('admin.bookings.show', $booking) }}">{{ $booking->client->name }}</a>
                                            <span class="cell-sub">{{ $booking->booking_reference }}</span>
                                        </td>
                                        <td data-label="Session">
                                            <div class="fw-semibold">{{ $booking->package?->name ?? 'Build Your Own' }}</div>
                                            <span class="cell-sub">{{ $booking->session_date->format('M j') }} · {{ $booking->start_label }}</span>
                                        </td>
                                        <td data-label="Status" data-mobile-order="status"><x-status-badge :status="$booking->status" /></td>
                                        <td class="text-end fw-semibold" data-label="Total" data-mobile-nowrap>{{ peso($booking->total_amount) }}</td>
                                        <td class="text-end" data-label="Actions" data-mobile-order="actions">
                                            <a class="btn btn-ghost btn-icon btn-xs" href="{{ route('admin.bookings.show', $booking) }}" aria-label="Open booking"><i class="bi bi-chevron-right"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="surface mb-3">
                <div class="surface-header"><h2>Most-booked packages</h2></div>
                <div class="surface-body py-2">
                    @forelse ($topPackages as $package)
                        <div class="activity-row">
                            <span class="activity-icon"><i class="bi bi-box2-heart"></i></span>
                            <div class="activity-main">
                                <div class="activity-title">{{ $package->name }}</div>
                                <div class="activity-meta">{{ $package->bookings_count }} booking{{ $package->bookings_count === 1 ? '' : 's' }} · {{ $package->formatted_price }}</div>
                            </div>
                            <a class="btn btn-ghost btn-icon btn-xs" href="{{ route('admin.packages.edit', $package) }}" aria-label="Edit package"><i class="bi bi-pencil"></i></a>
                        </div>
                    @empty
                        <p class="small text-muted-ink mb-0 py-2">No package bookings yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="surface surface-pad">
                <div class="form-section-title">Quick actions</div>
                <div class="d-grid gap-2">
                    <a class="quick-action" href="{{ route('admin.packages.create') }}">
                        <span class="qa-icon"><i class="bi bi-plus-lg"></i></span>
                        <span><strong>Add a package</strong><span>Publish a new signature session</span></span>
                    </a>
                    <a class="quick-action" href="{{ route('admin.schedule-blocks.index') }}">
                        <span class="qa-icon"><i class="bi bi-calendar-x"></i></span>
                        <span><strong>Block a period</strong><span>Holidays, maintenance, personal time</span></span>
                    </a>
                    <a class="quick-action" href="{{ route('admin.payments.index') }}">
                        <span class="qa-icon"><i class="bi bi-cash-coin"></i></span>
                        <span><strong>Record a payment</strong><span>Downpayments and balances</span></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
