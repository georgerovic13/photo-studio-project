@extends('layouts.admin')

@section('title', 'Bookings — Studio manager')
@section('topbar', 'Booking management')

@section('content')
<div class="d-flex flex-column gap-4">
    <!-- Status quick pill counters -->
    <div id="bookingStatusTabs" class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.bookings.index') }}"
           data-status-tab=""
           data-active-class="btn-dark"
           class="btn btn-sm {{ $status === '' ? 'btn-dark' : 'btn-outline-dark' }}">
            <span class="booking-status-label">All Bookings</span> <span class="badge bg-secondary-subtle text-secondary ms-1">{{ $counts->sum() }}</span>
        </a>
        <a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}"
           data-status-tab="pending"
           data-active-class="btn-warning text-dark"
           class="btn btn-sm {{ $status === 'pending' ? 'btn-warning text-dark' : 'btn-outline-dark' }}">
            <i class="bi bi-hourglass-split me-1"></i><span class="booking-status-label">Pending</span>
            @if(isset($counts['pending']))
                <span class="badge bg-warning text-dark ms-1">{{ $counts['pending'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.bookings.index', ['status' => 'approved']) }}"
           data-status-tab="approved"
           data-active-class="btn-success"
           class="btn btn-sm {{ $status === 'approved' ? 'btn-success' : 'btn-outline-dark' }}">
            <i class="bi bi-check-circle me-1"></i><span class="booking-status-label">Approved</span>
            @if(isset($counts['approved']))
                <span class="badge bg-success-subtle text-success ms-1">{{ $counts['approved'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.bookings.index', ['status' => 'quoted']) }}"
           data-status-tab="quoted"
           data-active-class="btn-info text-dark"
           class="btn btn-sm {{ $status === 'quoted' ? 'btn-info text-dark' : 'btn-outline-dark' }}">
            <i class="bi bi-file-earmark-text me-1"></i><span class="booking-status-label">Quoted</span>
            @if(isset($counts['quoted']))
                <span class="badge bg-info-subtle text-info-emphasis ms-1">{{ $counts['quoted'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.bookings.index', ['status' => 'completed']) }}"
           data-status-tab="completed"
           data-active-class="btn-primary"
           class="btn btn-sm {{ $status === 'completed' ? 'btn-primary' : 'btn-outline-dark' }}">
            <i class="bi bi-award me-1"></i><span class="booking-status-label">Completed</span>
            @if(isset($counts['completed']))
                <span class="badge bg-primary-subtle text-primary ms-1">{{ $counts['completed'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.bookings.index', ['status' => 'cancelled']) }}"
           data-status-tab="cancelled"
           data-active-class="btn-secondary"
           class="btn btn-sm {{ $status === 'cancelled' ? 'btn-secondary' : 'btn-outline-dark' }}">
            <span class="booking-status-label">Cancelled</span>
        </a>
    </div>

    <!-- Filters card -->
    <div class="card card-clean">
        <div class="card-body p-3 p-md-4">
            <form id="bookingFilterForm" method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 align-items-center">
                <input type="hidden" id="bookingStatusInput" name="status" value="{{ $status }}">
                <input type="hidden" id="bookingSortInput" name="sort" value="{{ $sort }}">

                <div class="col-12 col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="bookingSearchInput" type="search" name="q" class="form-control" placeholder="Search reference, client name, or package..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-12 col-sm-4 col-lg-3">
                    <select id="bookingPackageFilter" name="package" class="form-select" aria-label="Package">
                        <option value="">All Packages</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}" @selected((string) $packageFilter === (string) $pkg->id)>{{ $pkg->filter_label }}</option>
                        @endforeach
                        <option value="build_your_own" @selected($packageFilter === 'build_your_own')>Build Your Own</option>
                    </select>
                </div>
                <div class="col-12 col-sm-4 col-lg-2">
                    <select id="bookingPaymentFilter" name="payment" class="form-select" aria-label="Payment Status">
                        <option value="">All Payments</option>
                        <option value="paid" @selected($paymentStatus === 'paid')>Fully Paid</option>
                        <option value="partial" @selected($paymentStatus === 'partial')>Partially Paid</option>
                        <option value="unpaid" @selected($paymentStatus === 'unpaid')>Unpaid</option>
                    </select>
                </div>
                <div class="col-12 col-sm-4 col-lg-2">
                    <input id="bookingDateFilter" type="date" name="date" class="form-control" value="{{ $date }}" title="Session Date" aria-label="Session Date">
                </div>

                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-2 border-top">
                    <button id="bookingSortToggle" type="button" class="btn btn-sm btn-outline-dark d-inline-flex align-items-center gap-1" data-sort="{{ $sort }}">
                        <i class="bi {{ $sort === 'oldest' ? 'bi-arrow-up' : 'bi-arrow-down' }}"></i>
                        <span>{{ $sort === 'oldest' ? 'Oldest to Newest' : 'Newest to Oldest' }}</span>
                    </button>

                    <a id="clearAllFiltersBtn"
                       href="{{ route('admin.bookings.index', array_filter(['status' => $status, 'sort' => $sort !== 'newest' ? $sort : null])) }}"
                       class="btn btn-link text-muted p-0 text-decoration-none small ms-auto {{ ($search || $packageFilter || $paymentStatus || $date) ? '' : 'd-none' }}">
                        Clear all filters
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Bookings Table -->
    <div id="bookingsTableContainer" class="card card-clean">
        @include('admin.bookings._table')
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('bookingFilterForm');
    const statusInput = document.getElementById('bookingStatusInput');
    const sortInput = document.getElementById('bookingSortInput');
    const searchInput = document.getElementById('bookingSearchInput');
    const packageSelect = document.getElementById('bookingPackageFilter');
    const paymentSelect = document.getElementById('bookingPaymentFilter');
    const dateInput = document.getElementById('bookingDateFilter');
    const sortToggle = document.getElementById('bookingSortToggle');
    const clearBtn = document.getElementById('clearAllFiltersBtn');
    const statusTabs = document.getElementById('bookingStatusTabs');
    const tableContainer = document.getElementById('bookingsTableContainer');
    const baseUrl = form.getAttribute('action');

    let debounceTimer = null;
    let activeController = null;

    const updateClearVisibility = () => {
        const hasFilters = searchInput.value.trim() !== ''
            || packageSelect.value !== ''
            || paymentSelect.value !== ''
            || dateInput.value !== '';
        clearBtn.classList.toggle('d-none', !hasFilters);
    };

    const updateSortButtonUi = (sortDir) => {
        sortToggle.dataset.sort = sortDir;
        sortInput.value = sortDir;
        const icon = sortToggle.querySelector('i');
        const label = sortToggle.querySelector('span');

        if (sortDir === 'oldest') {
            icon.className = 'bi bi-arrow-up';
            label.textContent = 'Oldest to Newest';
        } else {
            icon.className = 'bi bi-arrow-down';
            label.textContent = 'Newest to Oldest';
        }
    };

    const updateActiveTabUi = (activeStatus) => {
        statusTabs.querySelectorAll('[data-status-tab]').forEach((tab) => {
            const tabStatus = tab.dataset.statusTab;
            const activeClasses = tab.dataset.activeClass.split(' ');
            tab.classList.remove('btn-outline-dark', 'btn-dark', 'btn-warning', 'btn-success', 'btn-info', 'btn-primary', 'btn-secondary', 'text-dark');
            if (tabStatus === activeStatus) {
                tab.classList.add(...activeClasses);
            } else {
                tab.classList.add('btn-outline-dark');
            }
        });
    };

    const buildFilterUrl = () => {
        const url = new URL(baseUrl, window.location.origin);
        const status = statusInput.value;
        const search = searchInput.value.trim();
        const pkg = packageSelect.value;
        const payment = paymentSelect.value;
        const date = dateInput.value;
        const sort = sortInput.value;

        if (status !== '') url.searchParams.set('status', status);
        if (search !== '') url.searchParams.set('q', search);
        if (pkg !== '') url.searchParams.set('package', pkg);
        if (payment !== '') url.searchParams.set('payment', payment);
        if (date !== '') url.searchParams.set('date', date);
        if (sort === 'oldest') url.searchParams.set('sort', 'oldest');

        return url.toString();
    };

    const fetchBookings = async (targetUrl) => {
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
                throw new Error('Failed to load bookings');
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

    const applyFilters = () => {
        updateClearVisibility();
        fetchBookings(buildFilterUrl());
    };

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        debounceTimer = setTimeout(() => {
            applyFilters();
        }, 250);
    });

    packageSelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        applyFilters();
    });

    paymentSelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        applyFilters();
    });

    dateInput.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        applyFilters();
    });

    sortToggle.addEventListener('click', () => {
        clearTimeout(debounceTimer);
        const nextSort = sortInput.value === 'oldest' ? 'newest' : 'oldest';
        updateSortButtonUi(nextSort);
        applyFilters();
    });

    statusTabs.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-status-tab]');
        if (!tab) {
            return;
        }
        event.preventDefault();
        clearTimeout(debounceTimer);
        const nextStatus = tab.dataset.statusTab;
        statusInput.value = nextStatus;
        updateActiveTabUi(nextStatus);
        applyFilters();
    });

    clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        searchInput.value = '';
        packageSelect.value = '';
        paymentSelect.value = '';
        dateInput.value = '';
        updateClearVisibility();
        fetchBookings(buildFilterUrl());
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        applyFilters();
    });

    tableContainer.addEventListener('click', (event) => {
        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchBookings(pageLink.href);
    });
});
</script>
@endpush
