@extends('layouts.admin')

@section('title', 'Packages — Studio manager')
@section('topbar', 'Package catalog')

@section('topbar-actions')
    <a href="{{ route('admin.packages.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> New package
    </a>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <div class="card card-clean">
        <div class="card-body p-3 p-md-4">
            <form id="packageFilterForm" method="GET" action="{{ route('admin.packages.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="packageSearchInput" type="search" name="search" class="form-control" placeholder="Search package name or description..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-xl-4">
                    <select id="packageStatusFilter" name="status" class="form-select">
                        <option value="all" @selected($status === 'all')>All Packages</option>
                        <option value="active" @selected($status === 'active')>Active Only</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive Only</option>
                        <option value="archived" @selected($status === 'archived')>Archived</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-xl-3 d-flex align-items-center justify-content-between justify-content-md-end gap-2">
                    <div id="clearFiltersWrap" class="{{ ($search || $status !== 'all') ? '' : 'd-none' }}">
                        <a id="clearFiltersBtn" href="{{ route('admin.packages.index') }}" class="btn btn-link text-muted p-0 text-decoration-none text-nowrap">Clear filters</a>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#addPackageModal">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Add Package
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="packagesTableContainer" class="card card-clean">
        @include('admin.packages._table')
    </div>
</div>

<div class="modal fade" id="addPackageModal" tabindex="-1" aria-labelledby="addPackageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="addPackageForm" method="POST" action="{{ route('admin.packages.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="addPackageModalLabel">Add Package</h5>
                    <p class="text-muted small mb-0">Create a new package for the studio catalog.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="newPackageName" class="form-label">Package Name <span class="text-danger">*</span></label>
                        <input type="text" id="newPackageName" name="name" maxlength="120" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="newPackagePrice" class="form-label">Price (₱ PHP) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input type="number" id="newPackagePrice" name="price" min="0" max="9999999" step="0.01" class="form-control @error('price') is-invalid @enderror" value="{{ old('price') }}" required>
                        </div>
                        @error('price')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="newPackageDuration" class="form-label">Duration <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" id="newPackageDuration" name="duration_minutes" min="30" max="1440" step="15" class="form-control @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes', 60) }}" required>
                            <span class="input-group-text">minutes</span>
                        </div>
                        @error('duration_minutes')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="newPackageStatus" class="form-label">Package Status <span class="text-danger">*</span></label>
                        <select id="newPackageStatus" name="is_active" class="form-select @error('is_active') is-invalid @enderror" required>
                            <option value="1" @selected(old('is_active', '1') === '1')>Active</option>
                            <option value="0" @selected(old('is_active') === '0')>Inactive</option>
                        </select>
                        @error('is_active')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="newPackageDescription" class="form-label">Description</label>
                        <textarea id="newPackageDescription" name="description" rows="3" maxlength="4000" class="form-control @error('description') is-invalid @enderror" placeholder="Describe who this package is for and what clients can expect...">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="newPackageServices" class="form-label">Services / Inclusions</label>
                        @php($selectedServices = array_map('strval', (array) old('selected_services', [])))
                        <select id="newPackageServices" name="selected_services[]" class="form-select @error('selected_services') is-invalid @enderror" multiple size="5" aria-describedby="newPackageServicesHelp">
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected(in_array((string) $service->id, $selectedServices, true))>
                                    {{ $service->name }} — {{ $service->category }}
                                </option>
                            @endforeach
                        </select>
                        <div id="newPackageServicesHelp" class="form-text">Choose one or more services. Each selected service is included once.</div>
                        @error('selected_services')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @if ($services->isEmpty())
                            <div class="text-muted small mt-1">No services are available yet. You can add inclusions later.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="savePackageButton" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1" aria-hidden="true"></i> Save Package
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="deletePackageModal" tabindex="-1" aria-labelledby="deletePackageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="deletePackageForm" method="POST" action="" class="modal-content" data-loading data-loading-label="Deleting...">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h5 class="modal-title" id="deletePackageModalLabel">Delete Package?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Permanently delete <strong id="deletePackageName"></strong>?</p>
                <p class="small text-muted-ink mb-0">This action cannot be undone. Packages with existing bookings cannot be deleted; archive them to preserve booking history.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Delete</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('packageFilterForm');
    const searchInput = document.getElementById('packageSearchInput');
    const statusSelect = document.getElementById('packageStatusFilter');
    const clearWrap = document.getElementById('clearFiltersWrap');
    const clearBtn = document.getElementById('clearFiltersBtn');
    const tableContainer = document.getElementById('packagesTableContainer');
    const createForm = document.getElementById('addPackageForm');
    const savePackageButton = document.getElementById('savePackageButton');
    const deletePackageForm = document.getElementById('deletePackageForm');
    const deletePackageName = document.getElementById('deletePackageName');
    const deletePackageModal = window.bootstrap.Modal.getOrCreateInstance(document.getElementById('deletePackageModal'));
    const baseUrl = form.getAttribute('action');

    let debounceTimer = null;
    let activeController = null;

    const updateClearVisibility = () => {
        const hasFilters = searchInput.value.trim() !== '' || statusSelect.value !== 'all';
        clearWrap.classList.toggle('d-none', !hasFilters);
    };

    const buildFilterUrl = () => {
        const url = new URL(baseUrl, window.location.origin);
        const search = searchInput.value.trim();
        const status = statusSelect.value;

        if (search !== '') {
            url.searchParams.set('search', search);
        }
        if (status && status !== 'all') {
            url.searchParams.set('status', status);
        }

        return url.toString();
    };

    const fetchPackages = async (targetUrl) => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        tableContainer.style.opacity = '0.6';

        try {
            const response = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error('Failed to load packages');
            }

            tableContainer.innerHTML = await response.text();
            window.history.replaceState({}, '', targetUrl);
            updateClearVisibility();
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.href = targetUrl;
            }
        } finally {
            tableContainer.style.opacity = '';
        }
    };

    statusSelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        fetchPackages(buildFilterUrl());
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        debounceTimer = setTimeout(() => {
            fetchPackages(buildFilterUrl());
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        fetchPackages(buildFilterUrl());
    });

    clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        searchInput.value = '';
        statusSelect.value = 'all';
        updateClearVisibility();
        fetchPackages(baseUrl);
    });

    tableContainer.addEventListener('click', (event) => {
        const deleteButton = event.target.closest('[data-delete-package]');
        if (deleteButton) {
            event.preventDefault();
            deletePackageForm.action = deleteButton.dataset.deleteUrl;
            deletePackageName.textContent = deleteButton.dataset.packageName;
            deletePackageModal.show();
            return;
        }

        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchPackages(pageLink.href);
    });

    let packageSubmitting = false;
    createForm.addEventListener('submit', (event) => {
        if (packageSubmitting) {
            event.preventDefault();
            return;
        }

        packageSubmitting = true;
        savePackageButton.disabled = true;
        savePackageButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Saving...';
    });

    @if ($errors->any())
        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('addPackageModal')).show();
    @endif
});
</script>
@endpush
