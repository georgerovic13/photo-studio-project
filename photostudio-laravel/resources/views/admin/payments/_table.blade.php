<div class="table-responsive"
     @isset($stats)
         data-confirmed-total="{{ peso($stats['confirmed']) }}"
         data-pending-total="{{ peso($stats['pending']) }}"
         data-this-month-total="{{ peso($stats['this_month']) }}"
     @endisset>
    <table class="table table-hover align-middle mb-0 responsive-table">
        <thead>
            <tr>
                <th>Date & Reference</th>
                <th>Booking / Client</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Status</th>
                <th>Recorded By</th>
                <th class="text-center" style="min-width: 120px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td data-label="Date &amp; Reference" data-mobile-order="key" data-mobile-wrap="reference">
                        <div class="fw-semibold text-dark">{{ $payment->payment_date->format('M j, Y') }}</div>
                        @if ($payment->reference_no)
                            <code class="small text-muted">{{ $payment->reference_no }}</code>
                        @else
                            <span class="text-muted small">No ref no.</span>
                        @endif
                    </td>
                    <td data-label="Booking / Client" data-mobile-wrap="reference">
                        @if ($payment->booking)
                            <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="fw-medium text-dark text-decoration-none font-monospace d-block">
                                {{ $payment->booking->booking_reference }}
                            </a>
                            <small class="text-muted">{{ $payment->booking->client->name }}</small>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td data-label="Amount" data-mobile-nowrap>
                        <span class="fw-bold fs-6">{{ peso($payment->amount) }}</span>
                    </td>
                    <td data-label="Method" data-mobile-nowrap>
                        <span class="badge bg-light text-dark border">{{ $payment->method->label() }}</span>
                    </td>
                    <td data-label="Status" data-mobile-order="status">
                        <x-status-badge :status="$payment->status" />
                    </td>
                    <td data-label="Recorded By">
                        <small class="text-muted">{{ $payment->recorder?->name ?? 'Admin' }}</small>
                    </td>
                    <td class="text-center align-middle" data-label="Actions" data-mobile-order="actions">
                        <div class="d-inline-flex align-items-center justify-content-center flex-nowrap" style="gap: 8px;">
                            @if ($payment->status === \App\Enums\PaymentStatus::Pending)
                                <form method="POST" action="{{ route('admin.payments.confirm', $payment) }}" class="d-inline-flex m-0 flex-shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-icon btn-success d-inline-flex align-items-center justify-content-center" title="Confirm payment">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="d-inline-flex m-0 flex-shrink-0" onsubmit="return confirm('Mark this payment as rejected?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-danger d-inline-flex align-items-center justify-content-center" title="Reject payment">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </form>
                            @elseif ($payment->status === \App\Enums\PaymentStatus::Confirmed)
                                <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="d-inline-flex m-0 flex-shrink-0" onsubmit="return confirm('Refund this payment? It will be deducted from client collections.');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-secondary d-inline-flex align-items-center justify-content-center" title="Refund payment">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" data-label="" class="text-center py-5 text-muted">
                        <i class="bi bi-credit-card display-6 d-block mb-2 text-muted opacity-50"></i>
                        No payments found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($payments->hasPages())
    <div class="card-footer bg-transparent py-3">
        {{ $payments->links() }}
    </div>
@endif
