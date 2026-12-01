@extends('layouts.admin')

@section('title', 'Services — Studio manager')
@section('topbar', 'Service catalog')

@section('topbar-actions')
    <a href="{{ route('admin.services.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> New service
    </a>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <div class="card card-clean">
        <div class="card-body p-3 p-md-4">
            <form id="serviceFilterForm" method="GET" action="{{ route('admin.services.index') }}" class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center gap-3">
                <div class="flex-grow-1">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="serviceSearchInput" type="search" name="search" class="form-control" placeholder="Search service name or description..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="flex-shrink-0" style="min-width: 210px;">
                    <select id="serviceCategoryFilter" name="category" class="form-select" aria-label="Category">
                        <option value="">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <a href="{{ route('admin.services.create') }}" class="btn btn-primary d-inline-flex align-items-center justify-content-center text-nowrap flex-shrink-0">
                    <i class="bi bi-plus-lg me-1"></i> Add Service
                </a>
                <div id="clearServiceFiltersWrap" class="flex-shrink-0 text-end {{ ($search || $category) ? '' : 'd-none' }}">
                    <a id="clearServiceFiltersBtn" href="{{ route('admin.services.index') }}" class="btn btn-link text-muted p-0 text-decoration-none">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div id="servicesTableContainer" class="card card-clean">
        @include('admin.services._table')
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('serviceFilterForm');
    const searchInput = document.getElementById('serviceSearchInput');
    const categorySelect = document.getElementById('serviceCategoryFilter');
    const clearWrap = document.getElementById('clearServiceFiltersWrap');
    const clearBtn = document.getElementById('clearServiceFiltersBtn');
    const tableContainer = document.getElementById('servicesTableContainer');
    const baseUrl = form.getAttribute('action');

    let debounceTimer = null;
    let activeController = null;

    const updateClearVisibility = () => {
        const hasFilters = searchInput.value.trim() !== '' || categorySelect.value !== '';
        clearWrap.classList.toggle('d-none', !hasFilters);
    };

    const buildFilterUrl = () => {
        const url = new URL(baseUrl, window.location.origin);
        const search = searchInput.value.trim();
        const category = categorySelect.value;

        if (search !== '') url.searchParams.set('search', search);
        if (category !== '') url.searchParams.set('category', category);

        return url.toString();
    };

    const fetchServices = async (targetUrl) => {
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
                throw new Error('Failed to load services');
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

    categorySelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        fetchServices(buildFilterUrl());
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        debounceTimer = setTimeout(() => {
            fetchServices(buildFilterUrl());
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        fetchServices(buildFilterUrl());
    });

    clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        searchInput.value = '';
        categorySelect.value = '';
        updateClearVisibility();
        fetchServices(baseUrl);
    });

    tableContainer.addEventListener('click', (event) => {
        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchServices(pageLink.href);
    });
});
</script>
@endpush
