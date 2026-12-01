@extends('layouts.client')

@section('title', $booking->booking_reference.' · Lumen Studio')

@section('content')
    @php
        $status = $booking->status;
        $canCancel = $booking->isCancellableByClient();
        $isQuoted = $status === \App\Enums\BookingStatus::Quoted;
        $isPending = $status === \App\Enums\BookingStatus::Pending;
        $isRejected = $status === \App\Enums\BookingStatus::Rejected;
        $isCancelled = $status === \App\Enums\BookingStatus::Cancelled;
        $isCompleted = $status === \App\Enums\BookingStatus::Completed;
        $packageIsPublic = $booking->package && ! $booking->package->trashed() && $booking->package->is_active;
    @endphp

    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">Booking details</div>
                <h1>{{ $booking->package?->name ?? 'Build Your Own session' }}</h1>
                <p>
                    Reference <span class="font-monospace">{{ $booking->booking_reference }}</span>
                    · submitted {{ $booking->created_at->format('M j, Y') }}
                </p>
            </div>
            <div class="page-actions">
                <a class="btn btn-ghost" href="{{ route('client.bookings.index') }}"><i class="bi bi-arrow-left"></i> All bookings</a>
                <x-status-badge :status="$status" />
            </div>
        </div>

        @if ($isQuoted)
            <div class="alert alert-info mb-4">
                <i class="bi bi-file-earmark-text-fill"></i>
                <div class="flex-grow-1">
                    <strong>The studio sent a quotation.</strong>
                    Review the adjusted total below and accept it to return the booking to the review queue, or decline to cancel.
                </div>
            </div>
        @elseif ($isPending)
            <div class="alert alert-warning mb-4">
                <i class="bi bi-hourglass-split"></i>
                <div><strong>Waiting for studio review.</strong> We usually respond within 48 hours. You will receive an email as soon as the slot is approved or if we need to adjust something.</div>
            </div>
        @elseif ($status === \App\Enums\BookingStatus::Approved)
            <div class="alert alert-success mb-4">
                <i class="bi bi-check-circle-fill"></i>
                <div><strong>Your session is confirmed.</strong> The studio will contact you about the downpayment and any final preparation before the session.</div>
            </div>
        @elseif ($isRejected)
            <div class="alert alert-danger mb-4">
                <i class="bi bi-x-circle-fill"></i>
                <div><strong>This request was not approved.</strong> The studio sent the reason by email. You are welcome to submit a new request for another date or package.</div>
            </div>
        @elseif ($isCancelled)
            <div class="alert alert-secondary mb-4">
                <i class="bi bi-slash-circle"></i>
                <div><strong>This booking was cancelled.</strong> The slot has been released. Start a new request whenever you are ready.</div>
            </div>
        @elseif ($isCompleted)
            <div class="alert alert-primary mb-4">
                <i class="bi bi-award"></i>
                <div><strong>Session completed.</strong> Thank you for spending the day with us. Your payment history stays available below.</div>
            </div>
        @endif

        <div class="detail-hero">
            <div>
                <div class="ref">{{ $booking->booking_reference }}</div>
                <h1 class="mb-1">{{ $booking->session_date->format('l, F j, Y') }}</h1>
                <div class="text-muted-ink">
                    <i class="bi bi-clock me-1"></i>{{ $booking->start_label }} – {{ $booking->end_label }}
                    <span class="mx-2">·</span>
                    <i class="bi bi-hourglass-split me-1"></i>{{ $booking->formatted_duration }}
                    <span class="mx-2">·</span>
                    <i class="bi bi-tag me-1"></i>{{ $booking->booking_type->label() }}
                </div>
            </div>
            <div class="text-lg-end">
                <div class="small text-muted-ink">Estimated total</div>
                <div class="font-serif" style="font-size:2rem;line-height:1.1;">{{ peso($booking->total_amount) }}</div>
                @if ($canCancel)
                    <button class="btn btn-outline-ink btn-sm mt-2" type="button" data-bs-toggle="modal" data-bs-target="#cancelBookingModal">
                        <i class="bi bi-x-circle"></i> Cancel request
                    </button>
                @endif
            </div>
        </div>

        <div class="row g-4">
            <div class="col-xl-8">
                @if ($isQuoted)
                    <div class="surface surface-pad mb-4" style="border-color:#c9dce2;background:#f6fbfc;">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div>
                                <div class="eyebrow mb-2">Custom quotation</div>
                                <h2 style="font-size:1.3rem;">The studio adjusted your booking.</h2>
                                <p class="small text-muted-ink mb-0">Accepting returns it to the review queue. Declining cancels this request.</p>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted-ink">Adjusted total</div>
                                <div class="font-serif" style="font-size:1.9rem;line-height:1;">{{ peso($booking->total_amount) }}</div>
                            </div>
                        </div>

                        <div class="review-list mt-3">
                            <div class="review-row"><span class="label">Original subtotal</span><span class="value">{{ peso($booking->subtotal) }}</span></div>
                            <div class="review-row"><span class="label">Custom quote</span><span class="value">{{ peso($booking->custom_quote_amount) }}</span></div>
                            <div class="review-row"><span class="label">Discount</span><span class="value">− {{ peso($booking->discount_amount) }}</span></div>
                            <div class="review-row"><span class="label">Downpayment required</span><span class="value">{{ peso($booking->downpayment_required) }}</span></div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <form method="POST" action="{{ route('client.bookings.accept-quote', $booking) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Accept quotation</button>
                            </form>
                            <form method="POST" action="{{ route('client.bookings.decline-quote', $booking) }}" data-confirm="Declining cancels this booking and releases the slot. Continue?" data-confirm-title="Decline quotation?" data-confirm-button="Decline and cancel">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-outline-ink" type="submit">Decline quotation</button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="surface mb-4">
                    <div class="surface-header">
                        <h2>Session details</h2>
                        <span class="badge-soft badge rounded-pill">{{ $booking->booking_type->shortLabel() }}</span>
                    </div>
                    <div class="surface-body">
                        <div class="meta-grid mb-3">
                            <div class="meta-item">
                                <div class="meta-label">Date</div>
                                <div class="meta-value">{{ $booking->session_date->format('M j, Y') }}</div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-label">Start</div>
                                <div class="meta-value">{{ $booking->start_label }}</div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-label">End</div>
                                <div class="meta-value">{{ $booking->end_label }}</div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-label">Duration</div>
                                <div class="meta-value">{{ $booking->formatted_duration }}</div>
                            </div>
                        </div>

                        @if ($booking->preferences)
                            <div class="form-section-title">Preferences</div>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($booking->preferences as $key => $value)
                                    <span class="inclusion-chip"><i class="bi bi-palette"></i> {{ \Illuminate\Support\Str::headline($key) }}: {{ $value }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if ($booking->special_requests)
                            <div class="form-section-title">Special requests</div>
                            <p class="small text-muted-ink mb-0" style="white-space:pre-line;">{{ $booking->special_requests }}</p>
                        @endif
                    </div>
                </div>

                <div class="surface mb-4">
                    <div class="surface-header">
                        <h2>What is included</h2>
                        @if ($packageIsPublic)
                            <a class="btn btn-ghost btn-xs" href="{{ route('packages.show', $booking->package) }}">Package page <i class="bi bi-arrow-up-right"></i></a>
                        @endif
                    </div>
                    <div class="surface-body">
                        @forelse ($booking->lineItems as $line)
                            <div class="line-item">
                                <div>
                                    <div class="line-name">
                                        {{ $line->service_name }}
                                        @if ($line->is_package_inclusion)
                                            <span class="badge badge-soft">Included</span>
                                        @endif
                                    </div>
                                    <div class="line-sub">
                                        @if ($line->is_package_inclusion)
                                            Part of {{ $booking->package?->name ?? 'your package' }}
                                        @else
                                            {{ $line->quantity }} × {{ peso($line->unit_price) }}
                                            @if ($line->duration_minutes > 0) · adds {{ format_duration($line->duration_minutes * $line->quantity) }}@endif
                                        @endif
                                    </div>
                                </div>
                                <div class="line-amount">{{ $line->is_package_inclusion ? 'Included' : peso($line->line_total) }}</div>
                            </div>
                        @empty
                            <p class="small text-muted-ink mb-0">The studio will confirm the full inclusion list with you.</p>
                        @endforelse

                        <hr class="hr-soft my-3">

                        <div class="line-item">
                            <div class="line-name">Package / services subtotal</div>
                            <div class="line-amount">{{ peso($booking->subtotal) }}</div>
                        </div>
                        @if ((float) $booking->custom_quote_amount > 0)
                            <div class="line-item">
                                <div class="line-name">Custom quote</div>
                                <div class="line-amount">{{ peso($booking->custom_quote_amount) }}</div>
                            </div>
                        @endif
                        @if ((float) $booking->discount_amount > 0)
                            <div class="line-item">
                                <div class="line-name">Discount</div>
                                <div class="line-amount">− {{ peso($booking->discount_amount) }}</div>
                            </div>
                        @endif
                        <div class="line-item">
                            <div class="line-name fw-semibold">Total</div>
                            <div class="line-amount fw-semibold">{{ peso($booking->total_amount) }}</div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="col-xl-4">
                <div class="detail-sidebar">
                    <div class="surface surface-pad mb-3">
                        <div class="form-section-title">Payment</div>
                        <x-payment-progress :paid="$booking->confirmed_paid" :total="$booking->total_amount" />

                        <div class="review-list mt-3">
                            <div class="review-row"><span class="label">Recorded</span><span class="value">{{ peso($booking->confirmed_paid) }}</span></div>
                            <div class="review-row"><span class="label">Balance</span><span class="value">{{ peso($booking->balance) }}</span></div>
                            <div class="review-row"><span class="label">Downpayment</span><span class="value">{{ peso($booking->downpayment_required) }}</span></div>
                        </div>

                        <button type="button"
                                class="btn btn-soft w-100 mt-3"
                                id="openPaymentDetailsBtn"
                                data-bs-toggle="modal"
                                data-bs-target="#paymentDetailsModal"
                                data-url="{{ route('client.payments.show', $booking) }}">
                            <i class="bi bi-receipt"></i> Open payment details
                        </button>
                        <p class="small text-muted-ink mb-0 mt-2">Payments are recorded by the studio after you pay in person or by transfer.</p>
                    </div>

                    <div class="surface surface-pad mb-3">
                        <div class="form-section-title">Need a change?</div>
                        <p class="small text-muted-ink">Reschedules and date moves are handled by the studio. Send your preferred dates and we will check availability.</p>
                        <a class="btn btn-outline-ink btn-sm w-100" href="{{ route('contact') }}">Message the studio</a>
                    </div>

                    <div class="surface surface-pad">
                        <div class="form-section-title">Booking timeline</div>
                        <div class="timeline mt-2">
                            <div class="timeline-item is-done">
                                <div class="timeline-title">Request submitted</div>
                                <div class="timeline-meta">{{ $booking->created_at->format('M j, Y · g:i A') }}</div>
                            </div>
                            @if ($booking->approved_at)
                                <div class="timeline-item is-done">
                                    <div class="timeline-title">Approved by the studio</div>
                                    <div class="timeline-meta">{{ $booking->approved_at->format('M j, Y · g:i A') }}</div>
                                </div>
                            @elseif ($isQuoted)
                                <div class="timeline-item is-current">
                                    <div class="timeline-title">Quotation sent</div>
                                    <div class="timeline-meta">Waiting for your response</div>
                                </div>
                            @elseif ($isRejected || $isCancelled)
                                <div class="timeline-item is-current">
                                    <div class="timeline-title">{{ $status->label() }}</div>
                                    <div class="timeline-meta">The slot has been released</div>
                                </div>
                            @elseif (! $isCompleted)
                                <div class="timeline-item is-current">
                                    <div class="timeline-title">{{ $status->label() }}</div>
                                    <div class="timeline-meta">Waiting for the studio</div>
                                </div>
                            @endif
                            <div class="timeline-item {{ $isCompleted ? 'is-done' : '' }}">
                                <div class="timeline-title">Session day</div>
                                <div class="timeline-meta">{{ $booking->session_label }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="paymentDetailsModal" tabindex="-1" aria-labelledby="paymentDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentDetailsModalLabel">Payment details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="paymentDetailsModalBody">
                    <div class="text-center py-5 text-muted-ink">
                        <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
                        Loading payment details…
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-primary btn-sm" id="printReceiptBtn" disabled>
                        <i class="bi bi-printer me-1"></i> Print Receipt
                    </button>
                    <button type="button" class="btn btn-outline-ink btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @if ($canCancel)
        <div class="modal fade" id="cancelBookingModal" tabindex="-1" aria-labelledby="cancelBookingLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('client.bookings.cancel', $booking) }}" data-loading>
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <h5 class="modal-title" id="cancelBookingLabel">Cancel this booking?</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted-ink">The slot will be released and the studio will be notified. If you are inside the cancellation cutoff, contact the studio directly instead.</p>
                            <label class="form-label" for="cancelReason">Reason <span class="text-muted-ink fw-normal">(optional)</span></label>
                            <textarea class="form-control" id="cancelReason" name="reason" rows="3" maxlength="1000" placeholder="A quick note helps the studio plan…"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Keep booking</button>
                            <button type="submit" class="btn btn-danger" data-loading-label="Cancelling…">Cancel booking</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('head')
<style>
#paymentReceiptPrintArea {
    display: none;
}

@media print {
    @page {
        size: 100mm auto;
        margin: 5mm;
    }

    html,
    body.printing-payment-receipt {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    body.printing-payment-receipt > *:not(#paymentReceiptPrintArea) {
        display: none !important;
    }

    body.printing-payment-receipt #paymentReceiptPrintArea {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .receipt-print-sheet,
    .receipt-print-sheet * {
        box-sizing: border-box !important;
    }

    .receipt-print-sheet {
        width: 100%;
        max-width: 90mm;
        margin: 0 auto;
        background: #ffffff;
        color: #1f1d1a;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        font-size: 9.5pt;
        line-height: 1.38;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .receipt-header {
        text-align: center;
        padding-bottom: 2.5mm;
    }

    .receipt-studio-name {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 13pt;
        font-weight: 600;
        color: #1f1d1a;
        letter-spacing: 0.01em;
    }

    .receipt-studio-sub {
        font-size: 7.5pt;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #6c6459;
        margin-top: 0.5mm;
    }

    .receipt-title {
        display: inline-block;
        margin-top: 2.5mm;
        padding: 1mm 3mm;
        border: 1px solid #d9d0c1;
        border-radius: 3px;
        background: #fbf8f3;
        font-size: 8pt;
        font-weight: 700;
        letter-spacing: 0.12em;
        color: #1f1d1a;
    }

    .receipt-meta-grid {
        margin-top: 2mm;
        font-size: 8pt;
        color: #4b453c;
        line-height: 1.4;
    }

    .receipt-divider {
        border-top: 1px dashed #cfc5b4;
        margin: 2.5mm 0;
    }

    .receipt-section {
        break-inside: avoid;
    }

    .receipt-section-title {
        font-size: 7.5pt;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #6c6459;
        margin-bottom: 1.5mm;
    }

    .receipt-kv {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 3mm;
        padding: 0.6mm 0;
        font-size: 8.5pt;
    }

    .receipt-muted {
        color: #6c6459;
        flex-shrink: 0;
    }

    .receipt-val {
        text-align: right;
        color: #1f1d1a;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .receipt-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 8pt;
    }

    .receipt-strong {
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .receipt-status {
        font-weight: 600;
    }

    .receipt-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        font-variant-numeric: tabular-nums;
    }

    .receipt-table th {
        text-align: left;
        font-size: 7.5pt;
        font-weight: 600;
        color: #6c6459;
        border-bottom: 1px solid #e6dfd3;
        padding: 1mm 0;
    }

    .receipt-table td {
        padding: 1.1mm 0;
        border-bottom: 1px solid #f2ece2;
        vertical-align: top;
    }

    .receipt-table .text-end {
        text-align: right;
        white-space: nowrap;
        padding-left: 2mm;
    }

    .receipt-table .receipt-total-row td {
        border-bottom: 0;
        padding-top: 1.5mm;
        font-size: 9pt;
    }

    .receipt-tx {
        padding: 1.5mm 0;
        border-bottom: 1px solid #f2ece2;
        break-inside: avoid;
    }

    .receipt-tx:last-child {
        border-bottom: 0;
    }

    .receipt-tx-top {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 2mm;
        font-size: 8.5pt;
        font-weight: 500;
    }

    .receipt-tx-bottom {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 2mm;
        font-size: 7.5pt;
        color: #6c6459;
        margin-top: 0.4mm;
    }

    .receipt-empty {
        font-size: 8pt;
        color: #6c6459;
        padding: 1.5mm 0;
    }

    .receipt-footer {
        font-size: 7.5pt;
        color: #5f5648;
        line-height: 1.4;
        text-align: center;
        padding-top: 1mm;
    }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('paymentDetailsModal');
    const modalBody = document.getElementById('paymentDetailsModalBody');
    const openBtn = document.getElementById('openPaymentDetailsBtn');
    const printBtn = document.getElementById('printReceiptBtn');

    if (!modalEl || !modalBody || !openBtn) {
        return;
    }

    let activeController = null;
    let printArea = document.getElementById('paymentReceiptPrintArea');
    if (!printArea) {
        printArea = document.createElement('div');
        printArea.id = 'paymentReceiptPrintArea';
        document.body.appendChild(printArea);
    }

    const cleanupPrint = () => {
        document.body.classList.remove('printing-payment-receipt');
        printArea.innerHTML = '';
    };

    window.addEventListener('afterprint', cleanupPrint);

    const loadPaymentDetails = async () => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        if (printBtn) {
            printBtn.disabled = true;
        }

        modalBody.innerHTML = `
            <div class="text-center py-5 text-muted-ink">
                <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
                Loading payment details…
            </div>
        `;

        try {
            const response = await fetch(openBtn.dataset.url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error('Unable to load payment details.');
            }

            modalBody.innerHTML = await response.text();
            if (printBtn) {
                printBtn.disabled = false;
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <p class="small text-danger mb-3">Could not load the latest payment details. Please try again.</p>
                    <button type="button" class="btn btn-outline-ink btn-sm" id="retryPaymentDetailsBtn">Retry</button>
                </div>
            `;
            document.getElementById('retryPaymentDetailsBtn')?.addEventListener('click', loadPaymentDetails);
        }
    };

    printBtn?.addEventListener('click', () => {
        if (printBtn.disabled) {
            return;
        }

        const receiptTemplate = modalBody.querySelector('#paymentReceiptTemplate');
        if (receiptTemplate) {
            printArea.innerHTML = receiptTemplate.innerHTML;
        } else {
            printArea.innerHTML = modalBody.innerHTML;
        }

        document.body.classList.add('printing-payment-receipt');
        window.print();
    });

    modalEl.addEventListener('show.bs.modal', loadPaymentDetails);
    modalEl.addEventListener('hidden.bs.modal', () => {
        if (activeController) {
            activeController.abort();
        }
        cleanupPrint();
    });
});
</script>
@endpush
