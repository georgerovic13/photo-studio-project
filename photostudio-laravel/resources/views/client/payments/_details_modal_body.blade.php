<div class="d-flex flex-column gap-4">
    <!-- A. Payment Summary -->
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <div class="eyebrow mb-1">Payment Summary</div>
                <div class="fw-semibold font-monospace">{{ $booking->booking_reference }}</div>
                <div class="small text-muted-ink">
                    {{ $booking->client->name }} · {{ $booking->package?->display_name ?? $booking->package?->name ?? 'Build Your Own' }}
                </div>
                <div class="small text-muted-ink">{{ $booking->session_label }}</div>
            </div>
            <x-status-badge :status="$booking->payment_state" />
        </div>

        <x-payment-progress :paid="$totalPaid" :total="$totalAmount" :show-labels="false" class="mb-3" />

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 responsive-table">
                <thead>
                    <tr>
                        <th>Payment Information</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td data-label="Payment Information" data-mobile-order="key">Total Package Amount</td>
                        <td class="text-end fw-semibold" data-label="Amount" data-mobile-nowrap>{{ peso($totalAmount) }}</td>
                    </tr>
                    <tr>
                        <td data-label="Payment Information" data-mobile-order="key">Required Downpayment ({{ $downpaymentPercent }}%)</td>
                        <td class="text-end" data-label="Amount" data-mobile-nowrap>{{ peso($downpaymentRequired) }}</td>
                    </tr>
                    <tr>
                        <td data-label="Payment Information" data-mobile-order="key">Total Amount Paid</td>
                        <td class="text-end text-success fw-semibold" data-label="Amount" data-mobile-nowrap>{{ peso($totalPaid) }}</td>
                    </tr>
                    <tr>
                        <td data-label="Payment Information" data-mobile-order="key">Remaining Balance</td>
                        <td class="text-end fw-semibold {{ $remainingBalance > 0 ? 'text-danger' : 'text-success' }}" data-label="Amount" data-mobile-nowrap>
                            {{ peso($remainingBalance) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- B. Payment Breakdown -->
    <div>
        <div class="form-section-title mb-2">Payment Breakdown</div>
        <div class="review-list">
            <div class="review-row">
                <span class="label">Required Downpayment</span>
                <span class="value">{{ peso($downpaymentRequired) }}</span>
            </div>
            <div class="review-row">
                <span class="label">Recorded Payments</span>
                <span class="value">{{ peso($totalPaid) }}</span>
            </div>
            <div class="review-row">
                <span class="label">Remaining Balance</span>
                <span class="value">{{ peso($remainingBalance) }}</span>
            </div>
            <div class="review-row">
                <span class="label">Payment Completion</span>
                <span class="value">{{ $progressPercent }}%</span>
            </div>
        </div>
    </div>

    <!-- C. Payment Transaction History -->
    <div>
        <div class="form-section-title mb-2">Payment Transaction History</div>
        @if ($booking->payments->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 responsive-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Method</th>
                            <th>Recorded By</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($booking->payments as $payment)
                            <tr>
                                <td class="small" data-label="Date" data-mobile-nowrap>{{ $payment->payment_date->format('M j, Y') }}</td>
                                <td class="small font-monospace" data-label="Reference" data-mobile-order="key" data-mobile-wrap="reference">{{ $payment->reference_no ?: '—' }}</td>
                                <td class="small" data-label="Method" data-mobile-nowrap>{{ $payment->method->label() }}</td>
                                <td class="small text-muted-ink" data-label="Recorded By">{{ $payment->recorder?->name ?? 'Studio' }}</td>
                                <td class="text-end fw-semibold" data-label="Amount" data-mobile-nowrap>{{ peso($payment->amount) }}</td>
                                <td class="text-end" data-label="Status" data-mobile-order="status"><x-status-badge :status="$payment->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-3 rounded-3 border bg-light-subtle text-center small text-muted-ink">
                No payment transactions have been recorded for this booking yet.
            </div>
        @endif
    </div>

    <!-- D. Payment Instructions -->
    <div class="p-3 rounded-3 border" style="background: #fbf8f3;">
        <div class="small fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Payment Instructions</div>
        <p class="small text-muted-ink mb-0">
            Payments are recorded by the studio after you complete your payment in person or through bank transfer. Please keep your proof of payment and coordinate with the studio for payment verification.
        </p>
    </div>

    <template id="paymentReceiptTemplate">
        @include('client.payments._receipt_print')
    </template>
</div>
