<div class="receipt-print-sheet">
    <!-- Receipt Header -->
    <div class="receipt-header">
        <div class="receipt-studio-name">Lumen Studio</div>
        <div class="receipt-studio-sub">Photography Studio</div>
        <div class="receipt-title">PAYMENT RECEIPT</div>
        <div class="receipt-meta-grid">
            <div><span class="receipt-muted">Receipt Ref:</span> <strong class="receipt-mono">{{ $booking->booking_reference }}</strong></div>
            <div><span class="receipt-muted">Generated:</span> {{ now()->format('M j, Y · g:i A') }}</div>
        </div>
    </div>

    <div class="receipt-divider"></div>

    <!-- Payment Summary -->
    <div class="receipt-section">
        <div class="receipt-section-title">Payment Summary</div>
        <div class="receipt-kv">
            <span class="receipt-muted">Booking Ref</span>
            <span class="receipt-val receipt-mono">{{ $booking->booking_reference }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Client Name</span>
            <span class="receipt-val">{{ $booking->client->name }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Package</span>
            <span class="receipt-val">{{ $booking->package?->display_name ?? $booking->package?->name ?? 'Build Your Own' }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Session Date</span>
            <span class="receipt-val">{{ $booking->session_date->format('M j, Y (D)') }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Session Time</span>
            <span class="receipt-val">{{ $booking->start_label }} – {{ $booking->end_label }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Payment Status</span>
            <span class="receipt-val receipt-status">
                @if ($booking->payment_state === 'paid')
                    Fully Paid
                @elseif ($booking->payment_state === 'partial')
                    Partially Paid
                @else
                    Unpaid
                @endif
            </span>
        </div>
    </div>

    <div class="receipt-divider"></div>

    <!-- Payment Information -->
    <div class="receipt-section">
        <div class="receipt-section-title">Payment Information</div>
        <table class="receipt-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Total Package Amount</td>
                    <td class="text-end receipt-strong">{{ peso($totalAmount) }}</td>
                </tr>
                <tr>
                    <td>Required Downpayment ({{ $downpaymentPercent }}%)</td>
                    <td class="text-end">{{ peso($downpaymentRequired) }}</td>
                </tr>
                <tr>
                    <td>Total Amount Paid</td>
                    <td class="text-end receipt-strong">{{ peso($totalPaid) }}</td>
                </tr>
                <tr class="receipt-total-row">
                    <td>Remaining Balance</td>
                    <td class="text-end receipt-strong">{{ peso($remainingBalance) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="receipt-divider"></div>

    <!-- Payment Breakdown -->
    <div class="receipt-section">
        <div class="receipt-section-title">Payment Breakdown</div>
        <div class="receipt-kv">
            <span class="receipt-muted">Required Downpayment</span>
            <span class="receipt-val">{{ peso($downpaymentRequired) }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Recorded Payments</span>
            <span class="receipt-val">{{ peso($totalPaid) }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Remaining Balance</span>
            <span class="receipt-val">{{ peso($remainingBalance) }}</span>
        </div>
        <div class="receipt-kv">
            <span class="receipt-muted">Payment Completion</span>
            <span class="receipt-val receipt-strong">{{ $progressPercent }}%</span>
        </div>
    </div>

    <div class="receipt-divider"></div>

    <!-- Payment Transaction History -->
    <div class="receipt-section">
        <div class="receipt-section-title">Transaction History</div>
        @forelse ($booking->payments as $payment)
            <div class="receipt-tx">
                <div class="receipt-tx-top">
                    <span>{{ $payment->payment_date->format('M j, Y') }} · {{ $payment->method->label() }}</span>
                    <span class="receipt-strong">{{ peso($payment->amount) }}</span>
                </div>
                <div class="receipt-tx-bottom">
                    <span>Ref: {{ $payment->reference_no ?: '—' }} · By: {{ $payment->recorder?->name ?? 'Studio' }}</span>
                    <span>{{ $payment->status->label() }}</span>
                </div>
            </div>
        @empty
            <div class="receipt-empty">
                No payment transactions have been recorded for this booking yet.
            </div>
        @endforelse
    </div>

    <div class="receipt-divider"></div>

    <!-- Payment Instructions -->
    <div class="receipt-footer">
        Payments are recorded by the studio after you complete your payment in person or through bank transfer. Please keep your proof of payment and coordinate with the studio for payment verification.
    </div>
</div>
