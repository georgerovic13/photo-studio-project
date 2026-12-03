@extends('layouts.admin')

@section('title', 'Clients — Studio manager')
@section('topbar', 'Client directory')

@section('content')
<div class="d-flex flex-column gap-4">
    <div class="card card-clean">
        <div class="card-body p-3 p-md-4">
            <form id="clientFilterForm" method="GET" action="{{ route('admin.clients.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="clientSearchInput" type="search" name="q" class="form-control" placeholder="Search client name, email, or phone..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-12 col-sm-8 col-md-4">
                    <select id="clientStatusFilter" name="status" class="form-select" aria-label="Client Status">
                        <option value="all" @selected($status === 'all')>All clients</option>
                        <option value="active" @selected($status === 'active')>Active accounts</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive accounts</option>
                    </select>
                </div>
                <div id="clearClientFiltersWrap" class="col-12 col-sm-4 col-md-1 text-sm-end {{ ($search || $status !== 'all') ? '' : 'd-none' }}">
                    <a id="clearClientFiltersBtn" href="{{ route('admin.clients.index') }}" class="btn btn-link text-muted p-0 text-decoration-none">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div id="clientsTableContainer" class="card card-clean">
        @include('admin.clients._table')
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('clientFilterForm');
    const searchInput = document.getElementById('clientSearchInput');
    const statusSelect = document.getElementById('clientStatusFilter');
    const clearWrap = document.getElementById('clearClientFiltersWrap');
    const clearBtn = document.getElementById('clearClientFiltersBtn');
    const tableContainer = document.getElementById('clientsTableContainer');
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

        if (search !== '') url.searchParams.set('q', search);
        if (status && status !== 'all') url.searchParams.set('status', status);

        return url.toString();
    };

    const fetchClients = async (targetUrl) => {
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
                throw new Error('Failed to load clients');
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
        fetchClients(buildFilterUrl());
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        debounceTimer = setTimeout(() => {
            fetchClients(buildFilterUrl());
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        fetchClients(buildFilterUrl());
    });

    clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        searchInput.value = '';
        statusSelect.value = 'all';
        updateClearVisibility();
        fetchClients(baseUrl);
    });

    tableContainer.addEventListener('click', (event) => {
        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchClients(pageLink.href);
    });
});
</script>
@endpush
