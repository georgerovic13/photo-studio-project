<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 responsive-table">
        <thead>
            <tr>
                <th style="min-width: 150px;">Reference</th>
                <th style="min-width: 180px;">Client</th>
                <th style="min-width: 180px;">Session Schedule</th>
                <th>Package / Type</th>
                <th>Total & Balance</th>
                <th>Status</th>
                <th class="text-center" style="min-width: 120px;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td data-label="Reference" data-mobile-order="key" data-mobile-wrap="reference">
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="fw-semibold text-decoration-none text-dark font-monospace">
                            {{ $booking->booking_reference }}
                        </a>
                        <small class="text-muted d-block">{{ $booking->created_at->format('M j, Y g:i A') }}</small>
                    </td>
                    <td data-label="Client">
                        <a href="{{ route('admin.clients.show', $booking->client) }}" class="text-dark fw-medium text-decoration-none d-block">
                            {{ $booking->client->name }}
                        </a>
                        <small class="text-muted d-block">{{ $booking->client->phone ?? $booking->client->email }}</small>
                    </td>
                    <td data-label="Session Schedule">
                        <div class="fw-medium text-dark">{{ $booking->session_date->format('M j, Y (D)') }}</div>
                        <small class="text-muted">
                            <i class="bi bi-clock me-1"></i>{{ $booking->start_label }} – {{ $booking->end_label }} ({{ $booking->formatted_duration }})
                        </small>
                    </td>
                    <td data-label="Package / Type">
                        @if ($booking->package)
                            <div class="fw-medium text-dark">{{ $booking->package->name }}</div>
                            <span class="badge bg-light text-secondary border small">{{ $booking->booking_type->label() }}</span>
                        @else
                            <div class="fw-medium text-dark">Build Your Own</div>
                            <span class="badge bg-light text-secondary border small">Custom service mix</span>
                        @endif
                    </td>
                    <td data-label="Total &amp; Balance" data-mobile-nowrap>
                        <div class="fw-semibold text-dark">{{ peso($booking->total_amount) }}</div>
                        @php($bal = $booking->balance)
                        @if ($bal <= 0)
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Fully Paid</span>
                        @else
                            <small class="text-danger d-block">Bal: {{ peso($bal) }}</small>
                        @endif
                    </td>
                    <td data-label="Status" data-mobile-order="status">
                        <x-status-badge :status="$booking->status" />
                    </td>
                    <td class="text-center align-middle" data-label="Actions" data-mobile-order="actions">
                        <div class="d-inline-flex align-items-center justify-content-center flex-nowrap" style="gap: 8px;">
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-dark d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                View
                            </a>

                            @if ($booking->status === \App\Enums\BookingStatus::Pending)
                                <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}" class="d-inline-flex m-0 flex-shrink-0" onsubmit="return confirm('Approve booking {{ $booking->booking_reference }}? This will lock the schedule slot.');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-success d-inline-flex align-items-center justify-content-center" title="Approve Booking">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" data-label="" class="text-center py-5 text-muted">
                        <i class="bi bi-journal-x display-6 d-block mb-2 text-muted opacity-50"></i>
                        No bookings found matching your search criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($bookings->hasPages())
    <div class="card-footer bg-transparent py-3">
        {{ $bookings->links() }}
    </div>
@endif
