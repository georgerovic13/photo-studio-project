<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th style="min-width: 240px;">Client</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Bookings</th>
                <th>Account Status</th>
                <th>Registered</th>
                <th class="text-end">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($clients as $client)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar bg-primary-subtle text-primary fw-bold" style="width:38px;height:38px;border-radius:50%;display:grid;place-items:center;">
                                {{ $client->initials }}
                            </div>
                            <div>
                                <a href="{{ route('admin.clients.show', $client) }}" class="fw-semibold text-dark text-decoration-none">
                                    {{ $client->name }}
                                </a>
                                <div class="small text-muted">{{ $client->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="small">{{ $client->phone ?: '—' }}</span>
                    </td>
                    <td>
                        <span class="small text-muted text-truncate d-inline-block" style="max-width: 220px;">{{ $client->address ?: '—' }}</span>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            {{ $client->bookings_count }} {{ Str::plural('booking', $client->bookings_count) }}
                        </span>
                    </td>
                    <td>
                        @if ($client->is_active)
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <small class="text-muted">{{ $client->created_at->format('M j, Y') }}</small>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.clients.show', $client) }}" class="btn btn-outline-dark btn-sm">
                            View profile
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-people display-6 d-block mb-2 text-muted opacity-50"></i>
                        No clients found matching your search.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($clients->hasPages())
    <div class="card-footer bg-transparent py-3">
        {{ $clients->links() }}
    </div>
@endif
