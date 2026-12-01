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
                <div class="col-12 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="packageSearchInput" type="search" name="search" class="form-control" placeholder="Search package name or description..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <select id="packageStatusFilter" name="status" class="form-select">
                        <option value="all" @selected($status === 'all')>All Packages</option>
                        <option value="active" @selected($status === 'active')>Active Only</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive Only</option>
                        <option value="archived" @selected($status === 'archived')>Archived</option>
                    </select>
                </div>
                <div id="clearFiltersWrap" class="col-12 col-sm-6 col-md-2 text-sm-end {{ ($search || $status !== 'all') ? '' : 'd-none' }}">
                    <a id="clearFiltersBtn" href="{{ route('admin.packages.index') }}" class="btn btn-link text-muted p-0 text-decoration-none">Clear filters</a>
                </div>
            </form>
        </div>
    </div>

    <div id="packagesTableContainer" class="card card-clean">
        @include('admin.packages._table')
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
        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchPackages(pageLink.href);
    });
});
</script>
@endpush
