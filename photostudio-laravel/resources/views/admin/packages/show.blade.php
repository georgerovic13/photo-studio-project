@extends('layouts.admin')

@section('title', $package->display_name.' — Studio manager')
@section('topbar', 'Package preview')

@section('topbar-actions')
    <a href="{{ route('admin.packages.edit', $package) }}" class="btn btn-primary btn-sm">
        <i class="bi bi-pencil me-1"></i> Edit package
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to packages
            </a>
            <div class="d-flex align-items-center gap-2">
                @if ($package->is_active && ! $package->is_archived)
                    <a href="{{ route('packages.show', $package) }}" target="_blank" rel="noopener" class="btn btn-outline-dark btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i> View client page
                    </a>
                @endif
                <span class="badge bg-light text-dark border">
                    ID: {{ $package->id }} · {{ $package->slug }}
                </span>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="card card-clean overflow-hidden">
                    <div class="package-cover" style="aspect-ratio: 16 / 9;">
                        <img
                            src="{{ $package->cover_url }}"
                            alt="{{ $package->cover_alt }}"
                            loading="eager"
                            decoding="async"
                            onerror="this.onerror=null;this.src='{{ asset('images/package-placeholder.svg') }}';"
                        >
                        <span class="cover-label">{{ $package->status_label }} · {{ $package->display_name }}</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                            <div>
                                <h4 class="fw-semibold mb-1">{{ $package->display_name }}</h4>
                                <code class="small text-muted">{{ $package->slug }}</code>
                            </div>
                            @if ($package->status_key === 'archived')
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $package->status_label }}</span>
                            @elseif ($package->status_key === 'active')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $package->status_label }}</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $package->status_label }}</span>
                            @endif
                        </div>

                        <p class="text-muted mb-0">
                            {{ $package->description ?: 'No description provided for this package.' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card card-clean mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">Package summary</h5>
                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <span class="text-muted small">Price</span>
                                <span class="fw-semibold fs-5">{{ $package->formatted_price }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <span class="text-muted small">Session duration</span>
                                <span class="fw-semibold">{{ $package->formatted_duration }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <span class="text-muted small">Total bookings</span>
                                <span class="badge bg-light text-dark border">{{ $package->bookings_count }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Image source</span>
                                <span class="small text-muted text-truncate" style="max-width: 200px;">
                                    {{ $package->cover_image ? basename($package->cover_image) : 'Default catalog / placeholder' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-clean">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-semibold mb-0">Included services</h5>
                            <span class="badge bg-light text-secondary border">{{ $package->services->count() }} {{ Str::plural('service', $package->services->count()) }}</span>
                        </div>

                        @if ($package->services->isNotEmpty())
                            <ul class="list-group list-group-flush">
                                @foreach ($package->services as $service)
                                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-semibold small">{{ $service->name }}</div>
                                            <div class="text-muted" style="font-size: .78rem;">{{ $service->category }}</div>
                                        </div>
                                        <span class="badge bg-light text-dark border">
                                            ×{{ $service->pivot->included_quantity }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted small mb-0">No included services configured for this package.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
