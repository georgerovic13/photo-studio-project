<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th style="min-width: 145px;">Date & Time</th>
                <th style="min-width: 140px;">Booking / Client</th>
                <th style="min-width: 130px;">Recipient</th>
                <th style="min-width: 100px;">Event</th>
                <th style="min-width: 260px;">Message</th>
                <th style="min-width: 110px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>
                        <div class="fw-medium text-dark small">{{ $log->created_at->format('M j, Y') }}</div>
                        <small class="text-muted">{{ $log->created_at->format('g:i A') }}</small>
                    </td>
                    <td>
                        @if ($log->booking)
                            <a href="{{ route('admin.bookings.show', $log->booking) }}" class="fw-medium text-dark text-decoration-none font-monospace small d-block">
                                {{ $log->booking->booking_reference }}
                            </a>
                            <small class="text-muted">{{ $log->booking->client?->name ?? '—' }}</small>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                    <td>
                        <code class="small text-dark">{{ $log->recipient ?: '—' }}</code>
                    </td>
                    <td>
                        @if ($log->event)
                            <span class="badge bg-light text-dark border text-capitalize">{{ $log->event }}</span>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="small text-dark" style="max-width: 360px;">{{ $log->message }}</div>
                        @if ($log->status === 'failed' && $log->error_message)
                            <small class="text-danger d-block mt-1">{{ \Illuminate\Support\Str::limit($log->error_message, 120) }}</small>
                        @endif
                    </td>
                    <td>
                        <x-status-badge :status="$log->status" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-chat-left-text display-6 d-block mb-2 text-muted opacity-50"></i>
                        No SMS logs found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($logs->hasPages())
    <div class="card-footer bg-transparent py-3">
        {{ $logs->links() }}
    </div>
@endif
