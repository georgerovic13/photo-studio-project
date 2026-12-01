@extends('layouts.admin')

@section('title', 'Payments — Studio manager')
@section('topbar', 'Payment management')

@section('topbar-actions')
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
        <i class="bi bi-plus-lg me-1"></i> Record payment
    </button>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <!-- Payment KPI Cards -->
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="card card-clean">
                <div class="card-body p-4">
                    <span class="text-muted small">Total Confirmed Collections</span>
                    <h3 id="statConfirmedTotal" class="fw-bold mb-0 text-success">{{ peso($stats['confirmed']) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-clean">
                <div class="card-body p-4">
                    <span class="text-muted small">Pending Verifications</span>
                    <h3 id="statPendingTotal" class="fw-bold mb-0 text-warning">{{ peso($stats['pending']) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card card-clean">
                <div class="card-body p-4">
                    <span class="text-muted small">Collected This Month</span>
                    <h3 id="statThisMonthTotal" class="fw-bold mb-0 text-primary">{{ peso($stats['this_month']) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card card-clean">
        <div class="card-body p-3 p-md-4">
            <form id="paymentFilterForm" method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input id="paymentSearchInput" type="search" name="q" class="form-control" placeholder="Search payment reference or booking..." value="{{ $search }}" autocomplete="off">
                    </div>
                </div>
                <div class="col-12 col-sm-5 col-lg-3">
                    <select id="paymentStatusFilter" name="status" class="form-select" aria-label="Payment Status">
                        <option value="">All Payment Statuses</option>
                        <option value="partial" @selected($status === 'partial')>Partial Payment</option>
                        <option value="complete" @selected($status === 'complete' || $status === 'paid')>Complete Payment</option>
                        <option value="unpaid" @selected($status === 'unpaid' || $status === 'none')>No Partial Payment</option>
                    </select>
                </div>
                <div class="col-12 col-sm-5 col-lg-3">
                    <select id="paymentSortFilter" name="sort" class="form-select" aria-label="Sort payments">
                        <option value="recent" @selected($sort === 'recent')>Most Recent</option>
                        <option value="oldest" @selected($sort === 'oldest')>Oldest</option>
                    </select>
                </div>
                <div id="clearPaymentFiltersWrap" class="col-12 col-sm-2 col-lg-1 text-sm-end {{ ($search || $status) ? '' : 'd-none' }}">
                    <a id="clearPaymentFiltersBtn" href="{{ route('admin.payments.index', $sort === 'oldest' ? ['sort' => 'oldest'] : []) }}" class="btn btn-link text-muted p-0 text-decoration-none">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Payments Table -->
    <div id="paymentsTableContainer" class="card card-clean">
        @include('admin.payments._table')
    </div>
</div>

<!-- Modal to Record Payment -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-labelledby="recordPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.payments.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="recordPaymentModalLabel">Record Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="booking_id" class="form-label">Booking <span class="text-danger">*</span></label>
                    <select id="booking_id" name="booking_id" class="form-select" required>
                        <option value="">Select booking...</option>
                        @foreach ($activeBookings as $b)
                            <option value="{{ $b->id }}">
                                {{ $b->booking_reference }} — {{ $b->client->name }} ({{ peso($b->total_amount) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="amount" class="form-label">Amount (₱ PHP) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">₱</span>
                        <input type="number" id="amount" name="amount" step="0.01" min="1" class="form-control" required placeholder="0.00">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="method" class="form-label">Method <span class="text-danger">*</span></label>
                        <select id="method" name="method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="gcash">GCash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="payment_date" class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" id="payment_date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="reference_no" class="form-label">Reference No.</label>
                    <input type="text" id="reference_no" name="reference_no" class="form-control" placeholder="GCash ref, bank slip, or receipt no.">
                </div>
                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Payment</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('paymentFilterForm');
    const searchInput = document.getElementById('paymentSearchInput');
    const statusSelect = document.getElementById('paymentStatusFilter');
    const sortSelect = document.getElementById('paymentSortFilter');
    const clearWrap = document.getElementById('clearPaymentFiltersWrap');
    const clearBtn = document.getElementById('clearPaymentFiltersBtn');
    const tableContainer = document.getElementById('paymentsTableContainer');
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
        const sort = sortSelect.value;

        if (search !== '') url.searchParams.set('q', search);
        if (status !== '') url.searchParams.set('status', status);
        if (sort === 'oldest') url.searchParams.set('sort', 'oldest');

        return url.toString();
    };

    const fetchPayments = async (targetUrl) => {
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
                throw new Error('Failed to load payments');
            }

            tableContainer.innerHTML = await response.text();
            const statsSource = tableContainer.querySelector('[data-pending-total]');
            if (statsSource) {
                const confirmedEl = document.getElementById('statConfirmedTotal');
                const pendingEl = document.getElementById('statPendingTotal');
                const thisMonthEl = document.getElementById('statThisMonthTotal');
                if (confirmedEl) confirmedEl.textContent = statsSource.dataset.confirmedTotal;
                if (pendingEl) pendingEl.textContent = statsSource.dataset.pendingTotal;
                if (thisMonthEl) thisMonthEl.textContent = statsSource.dataset.thisMonthTotal;
            }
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
        fetchPayments(buildFilterUrl());
    });

    sortSelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        fetchPayments(buildFilterUrl());
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        updateClearVisibility();
        debounceTimer = setTimeout(() => {
            fetchPayments(buildFilterUrl());
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        fetchPayments(buildFilterUrl());
    });

    clearBtn.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        searchInput.value = '';
        statusSelect.value = '';
        updateClearVisibility();
        fetchPayments(buildFilterUrl());
    });

    tableContainer.addEventListener('click', (event) => {
        const pageLink = event.target.closest('.pagination a');
        if (!pageLink) {
            return;
        }
        event.preventDefault();
        fetchPayments(pageLink.href);
    });
});
</script>
@endpush
