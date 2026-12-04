<div>
    <table class="table table-hover align-middle mb-0 w-100 responsive-table" style="table-layout: fixed;">
        <thead>
            <tr>
                <th class="px-2 px-xl-3 py-3" style="width: 28%;">Service</th>
                <th class="px-2 px-xl-3 py-3" style="width: 15%;">Category</th>
                <th class="px-2 px-xl-3 py-3" style="width: 10%;">Unit Price</th>
                <th class="px-2 px-xl-3 py-3" style="width: 12%;">Added Duration</th>
                <th class="px-2 px-xl-3 py-3 text-center" style="width: 8%;">Max Qty</th>
                <th class="px-2 px-xl-3 py-3" style="width: 10%;">Usage</th>
                <th class="px-2 px-xl-3 py-3" style="width: 8%;">Status</th>
                <th class="px-2 px-xl-3 py-3 text-center" style="width: 9%;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($services as $srv)
                <tr>
                    <td class="px-2 px-xl-3 py-3" data-label="Service" data-mobile-order="key">
                        <div class="fw-semibold text-dark text-truncate" title="{{ $srv->name }}">{{ $srv->name }}</div>
                        <div class="text-muted small text-truncate" title="{{ $srv->description ?? 'No description.' }}">
                            {{ $srv->description ?? 'No description.' }}
                        </div>
                        <code class="small text-muted d-block text-truncate">{{ $srv->slug }}</code>
                    </td>
                    <td class="px-2 px-xl-3 py-3" data-label="Category">
                        <span class="badge bg-light text-dark border text-wrap text-start">{{ $srv->category }}</span>
                    </td>
                    <td class="px-2 px-xl-3 py-3" data-label="Unit Price" data-mobile-nowrap>
                        <span class="fw-semibold">{{ $srv->formatted_price }}</span>
                    </td>
                    <td class="px-2 px-xl-3 py-3" data-label="Added Duration" data-mobile-nowrap>
                        <span class="badge bg-light text-secondary border text-wrap text-start">
                            {{ $srv->formatted_duration }}
                        </span>
                    </td>
                    <td class="px-2 px-xl-3 py-3 text-center" data-label="Max Qty" data-mobile-nowrap>
                        <span class="badge bg-light text-dark border">
                            {{ $srv->max_quantity }}
                        </span>
                    </td>
                    <td class="px-2 px-xl-3 py-3" data-label="Usage">
                        <small class="text-muted">{{ $srv->packages_count }} in pkg · {{ $srv->booking_services_count }} booked</small>
                    </td>
                    <td class="px-2 px-xl-3 py-3" data-label="Status" data-mobile-order="status">
                        @if ($srv->is_active)
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Inactive</span>
                        @endif
                    </td>
                    <td class="px-2 px-xl-3 py-3 text-center align-middle" data-label="Actions" data-mobile-order="actions">
                        <div class="d-inline-flex align-items-center justify-content-center flex-nowrap" style="gap: 8px;">
                            <a href="{{ route('admin.services.edit', $srv) }}" class="btn btn-sm btn-icon btn-outline-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" title="Edit service">
                                <i class="bi bi-pencil"></i>
                            </a>

                            <form method="POST" action="{{ route('admin.services.toggle', $srv) }}" class="d-inline-flex m-0 flex-shrink-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-dark d-inline-flex align-items-center justify-content-center" title="{{ $srv->is_active ? 'Deactivate' : 'Activate' }}">
                                    <i class="bi {{ $srv->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" data-label="" class="text-center py-5 text-muted">
                        <i class="bi bi-stars display-6 d-block mb-2 text-muted opacity-50"></i>
                        No services found matching your criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($services->hasPages())
    <div class="card-footer bg-transparent py-3">
        {{ $services->links() }}
    </div>
@endif
