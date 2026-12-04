@extends('layouts.admin')

@section('title', $client->name.' — Studio manager')
@section('topbar', 'Client details')

@section('topbar-actions')
    <a href="{{ route('admin.clients.index') }}" class="btn btn-outline-dark btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to clients
    </a>
@endsection

@section('content')
<div class="row g-4">
    <!-- Client Info Sidebar -->
    <div class="col-12 col-xl-4">
        <div class="card card-clean mb-4">
            <div class="card-body p-4 text-center">
                <div class="avatar bg-primary text-white fs-3 fw-bold mx-auto mb-3" style="width:72px;height:72px;border-radius:50%;display:grid;place-items:center;">
                    {{ $client->initials }}
                </div>
                <h5 class="fw-bold mb-1">{{ $client->name }}</h5>
                <p class="text-muted small mb-3">Client since {{ $client->created_at->format('M Y') }}</p>

                <div class="d-flex justify-content-center gap-2 mb-3">
                    @if ($client->is_active)
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active Account</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                    @endif
                </div>

                <div class="text-start border-top pt-3">
                    <div class="mb-2">
                        <small class="text-muted d-block">Email Address</small>
                        <a href="mailto:{{ $client->email }}" class="text-dark text-decoration-none">
                            <i class="bi bi-envelope me-1 text-muted"></i> {{ $client->email }}
                        </a>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted d-block">Phone Number</small>
                        <a href="tel:{{ $client->phone }}" class="text-dark text-decoration-none">
                            <i class="bi bi-telephone me-1 text-muted"></i> {{ $client->phone ?: 'Not provided' }}
                        </a>
                    </div>
                    <div>
                        <small class="text-muted d-block">Address</small>
                        <div class="text-dark small">{{ $client->address ?: 'Not provided' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Client Stats -->
        <div class="card card-clean">
            <div class="card-header bg-transparent py-3">
                <h6 class="card-title mb-0 fw-semibold">Engagement Summary</h6>
            </div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Bookings:</span>
                    <span class="fw-bold">{{ $stats['bookings'] }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Upcoming Sessions:</span>
                    <span class="fw-bold text-primary">{{ $stats['upcoming'] }}</span>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top">
                    <span class="text-muted">Total Spent (Confirmed):</span>
                    <span class="fw-bold text-success fs-5">{{ peso($stats['spent']) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Client Bookings History -->
    <div class="col-12 col-xl-8">
        <div class="card card-clean">
            <div class="card-header bg-transparent py-3">
                <h5 class="card-title mb-0 fw-semibold">Booking History</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 responsive-table">
                    <thead class="table-light">
                        <tr>
                            <th>Reference</th>
                            <th>Session Date & Time</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($client->bookings as $booking)
                            <tr>
                                <td data-label="Reference" data-mobile-order="key" data-mobile-wrap="reference">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="fw-semibold text-dark text-decoration-none font-monospace">
                                        {{ $booking->booking_reference }}
                                    </a>
                                </td>
                                <td data-label="Session Date &amp; Time" data-mobile-nowrap>
                                    <div class="fw-medium text-dark">{{ $booking->session_date->format('M j, Y') }}</div>
                                    <small class="text-muted">{{ $booking->start_label }} – {{ $booking->end_label }}</small>
                                </td>
                                <td data-label="Package">
                                    <span class="small fw-medium">{{ $booking->package?->name ?? 'Build Your Own' }}</span>
                                </td>
                                <td data-label="Amount" data-mobile-nowrap>
                                    <span class="fw-semibold">{{ peso($booking->total_amount) }}</span>
                                </td>
                                <td data-label="Status" data-mobile-order="status">
                                    <x-status-badge :status="$booking->status" />
                                </td>
                                <td class="text-end" data-label="Actions" data-mobile-order="actions">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-outline-dark btn-sm">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" data-label="" class="text-center py-5 text-muted">
                                    No bookings found for this client.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
