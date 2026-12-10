<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 responsive-table">
        <thead>
            <tr>
                <th style="min-width: 260px;">Package</th>
                <th>Price</th>
                <th>Duration</th>
                <th>Inclusions</th>
                <th>Bookings</th>
                <th>Status</th>
                <th class="text-end" style="min-width: 220px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($packages as $pkg)
                <tr>
                    <td data-label="Package" data-mobile-order="key">
                        <div class="d-flex align-items-center gap-3">
                            <a href="{{ route('admin.packages.show', $pkg) }}" class="flex-shrink-0 d-block rounded overflow-hidden border bg-light" style="width: 64px; height: 42px;" title="Preview {{ $pkg->display_name }}">
                                <img
                                    src="{{ $pkg->cover_url }}"
                                    alt="{{ $pkg->cover_alt }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-100 h-100"
                                    style="object-fit: cover; display: block;"
                                    onerror="this.onerror=null;this.src='{{ asset('images/package-placeholder.svg') }}';"
                                >
                            </a>
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark">{{ $pkg->display_name }}</div>
                                <div class="text-muted small text-truncate" style="max-width: 280px;">
                                    {{ $pkg->description ?? 'No description provided.' }}
                                </div>
                                <code class="small text-muted">{{ $pkg->slug }}</code>
                            </div>
                        </div>
                    </td>
                    <td data-label="Price" data-mobile-nowrap>
                        <span class="fw-semibold">{{ $pkg->formatted_price }}</span>
                    </td>
                    <td data-label="Duration" data-mobile-nowrap>
                        <span class="badge bg-light text-dark border">{{ $pkg->formatted_duration }}</span>
                    </td>
                    <td data-label="Inclusions" data-mobile-nowrap>
                        <span class="badge bg-light text-secondary border">
                            {{ $pkg->services_count }} {{ Str::plural('service', $pkg->services_count) }}
                        </span>
                    </td>
                    <td data-label="Bookings" data-mobile-nowrap>
                        <span class="badge bg-light text-dark border">
                            {{ $pkg->bookings_count }}
                        </span>
                    </td>
                    <td data-label="Status" data-mobile-order="status">
                        @if ($pkg->status_key === 'archived')
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $pkg->status_label }}</span>
                        @elseif ($pkg->status_key === 'active')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $pkg->status_label }}</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $pkg->status_label }}</span>
                        @endif
                    </td>
                    <td class="text-end align-middle" data-label="Actions" data-mobile-order="actions">
                        <div class="d-flex align-items-center justify-content-end flex-nowrap" style="gap: 8px;">
                            <a href="{{ route('admin.packages.show', $pkg) }}" class="btn btn-sm btn-icon btn-outline-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" title="View package">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('admin.packages.edit', $pkg) }}" class="btn btn-sm btn-icon btn-outline-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" title="Edit package">
                                <i class="bi bi-pencil"></i>
                            </a>

                            @if (! $pkg->is_archived)
                                <form method="POST" action="{{ route('admin.packages.toggle', $pkg) }}" class="d-inline-flex m-0 flex-shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-dark d-inline-flex align-items-center justify-content-center" title="{{ $pkg->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="bi {{ $pkg->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.packages.archive', $pkg) }}" class="d-inline-flex m-0 flex-shrink-0" onsubmit="return confirm('Archive this package? It will no longer be available for new bookings.');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-danger d-inline-flex align-items-center justify-content-center" title="Archive package">
                                        <i class="bi bi-archive"></i>
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.packages.restore', $pkg) }}" class="d-inline-flex m-0 flex-shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-success d-inline-flex align-items-center justify-content-center" title="Restore package">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                            @endif

                            <button
                                type="button"
                                class="btn btn-sm btn-icon btn-outline-danger d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                title="Delete package permanently"
                                aria-label="Delete {{ $pkg->display_name }}"
                                data-delete-package
                                data-delete-url="{{ route('admin.packages.destroy', $pkg) }}"
                                data-package-name="{{ $pkg->display_name }}"
                            >
                                <i class="bi bi-trash3" aria-hidden="true"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" data-label="" class="text-center py-5 text-muted">
                        <i class="bi bi-box2 display-6 d-block mb-2 text-muted opacity-50"></i>
                        No packages found matching your criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($packages->hasPages())
    <div class="card-footer bg-transparent py-3">
        {{ $packages->links() }}
    </div>
@endif
