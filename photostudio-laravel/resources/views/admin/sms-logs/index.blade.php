@extends('layouts.admin')

@section('title', 'SMS Logs — Studio manager')
@section('topbar', 'SMS logs')

@section('content')
<div class="d-flex flex-column gap-4">
    <!-- Summary Cards -->
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="card card-clean">
                <div class="card-body p-4">
                    <span class="text-muted small">Total SMS</span>
                    <h3 class="fw-bold mb-0 text-dark">{{ $stats['total'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-clean">
                <div class="card-body p-4">
                    <span class="text-muted small">Sent</span>
                    <h3 class="fw-bold mb-0 text-success">{{ $stats['sent'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-clean">
                <div class="card-body p-4">
                    <span class="text-muted small">Failed</span>
                    <h3 class="fw-bold mb-0 text-danger">{{ $stats['failed'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card card-clean">
        <div class="card-body p-3 p-md-4">
            <form id="smsLogFilterForm" method="GET" action="{{ route('admin.sms-logs.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="smsLogSearchInput" type="search" name="q" class="form-control" placeholder="Search booking reference, phone, or message..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-12 col-sm-8 col-md-4">
                    <select id="smsLogStatusFilter" name="status" class="form-select" aria-label="SMS Status">
                        <option value="">All SMS Statuses</option>
                        <option value="sent" @selected($status === 'sent')>Sent</option>
                        <option value="failed" @selected($status === 'failed')>Failed</option>
                    </select>
                </div>
                <div id="clearSmsLogFiltersWrap" class="col-12 col-sm-4 col-md-1 text-sm-end {{ ($search || $status) ? '' : 'd-none' }}">
                    <a id="clearSmsLogFiltersBtn" href="{{ route('admin.sms-logs.index') }}" class="btn btn-link text-muted p-0 text-decoration-none">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- SMS Logs Table -->
    <div id="smsLogsTableContainer" class="card card-clean">
        @include('admin.sms-logs._table')
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('smsLogFilterForm');
    const searchInput = document.getElementById('smsLogSearchInput');
    const statusSelect = document.getElementById('smsLogStatusFilter');
    const clearWrap = document.getElementById('clearSmsLogFiltersWrap');
    const clearBtn = document.getElementById('clearSmsLogFiltersBtn');
    const tableContainer = document.getElementById('smsLogsTableContainer');
    const baseUrl = form.getAttribute('action');

    let debounceTimer = null;
    let activeController = null;

    const updateClearVisibility = () => {
        const hasFilters = searchInput.value.trim() !== '' || statusSelect.value !== '';
        clearWrap.classList.toggle('d-none', !hasFilters);
    };

    const buildFilterUrl = () => {
        const url = new URL(baseUrl, window.location.origin);
        const search = searchInput.value.trim();
        const status = statusSelect.value;

        if (search !== '') url.searchParams.set('q', search);
        if (status !== '') url.searchParams.set('status', status);

        return url.toString();
    };

    const fetchLogs = async (targetUrl) => {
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
                throw new Error('Failed to load SMS logs');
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
        fetchLogs(buildFilterUrl());
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        debounceTimer = setTimeout(() => {
            fetchLogs(buildFilterUrl());
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        fetchLogs(buildFilterUrl());
    });

    clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        searchInput.value = '';
        statusSelect.value = '';
        updateClearVisibility();
        fetchLogs(baseUrl);
    });

    tableContainer.addEventListener('click', (event) => {
        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchLogs(pageLink.href);
    });
});
</script>
@endpush
