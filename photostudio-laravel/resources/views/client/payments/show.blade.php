@extends('layouts.client')

@section('title', 'Payment details · '.$booking->booking_reference)

@push('head')
@include('client.payments._receipt_print_styles')
@endpush

@section('content')
    <template id="paymentReceiptTemplate">
        @include('client.payments._receipt_print')
    </template>

    <div class="container-wide print-hidden">
        <div class="page-heading print-hidden">
            <div>
                <div class="eyebrow mb-2">Payment details</div>
                <h1>{{ $booking->package?->name ?? 'Build Your Own session' }}</h1>
                <p>Reference <span class="font-monospace">{{ $booking->booking_reference }}</span> · {{ $booking->session_label }}</p>
            </div>
            <div class="page-actions">
                <a class="btn btn-ghost" href="{{ route('client.payments.index') }}"><i class="bi bi-arrow-left"></i> All payments</a>
                <button class="btn btn-outline-ink" type="button" data-print><i class="bi bi-printer"></i> Print</button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="surface">
                    <div class="surface-header">
                        <h2>Payment history</h2>
                        <x-status-badge :status="$booking->payment_state" />
                    </div>

                    <div class="surface-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                            <div>
                                <div class="small text-muted-ink">Session</div>
                                <div class="fw-semibold">{{ $booking->session_date->format('l, F j, Y') }}</div>
                                <div class="small text-muted-ink">{{ $booking->start_label }} – {{ $booking->end_label }} · {{ $booking->formatted_duration }}</div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted-ink">Total</div>
                                <div class="font-serif" style="font-size:2rem;line-height:1;">{{ peso($booking->total_amount) }}</div>
                            </div>
                        </div>

                        <x-payment-progress :paid="$booking->confirmed_paid" :total="$booking->total_amount" class="mb-4" />

                        @forelse ($booking->payments->sortByDesc('payment_date') as $payment)
                            <div class="activity-row">
                                <span class="activity-icon"><i class="bi bi-cash-coin"></i></span>
                                <div class="activity-main">
                                    <div class="activity-title">
                                        {{ peso($payment->amount) }}
                                        <span class="text-muted-ink fw-normal">· {{ $payment->method->label() }}</span>
                                    </div>
                                    <div class="activity-meta">
                                        {{ $payment->payment_date->format('M j, Y') }}
                                        @if ($payment->reference_no) · Ref {{ $payment->reference_no }}@endif
                                        @if ($payment->notes) · {{ $payment->notes }}@endif
                                    </div>
                                </div>
                                <x-status-badge :status="$payment->status" />
                            </div>
                        @empty
                            <p class="small text-muted-ink mb-0">No payments recorded yet. The studio will record your downpayment after it is received.</p>
                        @endforelse
                    </div>
                </div>

                <div class="surface mt-4">
                    <div class="surface-header"><h2>Charges</h2></div>
                    <div class="surface-body">
                        @foreach ($booking->lineItems as $line)
                            <div class="line-item">
                                <div>
                                    <div class="line-name">{{ $line->service_name }} @if ($line->is_package_inclusion)<span class="badge badge-soft">Included</span>@endif</div>
                                    <div class="line-sub">{{ $line->quantity }} × {{ $line->is_package_inclusion ? 'included' : peso($line->unit_price) }}</div>
                                </div>
                                <div class="line-amount">{{ $line->is_package_inclusion ? '—' : peso($line->line_total) }}</div>
                            </div>
                        @endforeach

                        <hr class="hr-soft my-3">
                        <div class="line-item"><div class="line-name">Subtotal</div><div class="line-amount">{{ peso($booking->subtotal) }}</div></div>
                        @if ((float) $booking->custom_quote_amount > 0)
                            <div class="line-item"><div class="line-name">Custom quote</div><div class="line-amount">{{ peso($booking->custom_quote_amount) }}</div></div>
                        @endif
                        @if ((float) $booking->discount_amount > 0)
                            <div class="line-item"><div class="line-name">Discount</div><div class="line-amount">− {{ peso($booking->discount_amount) }}</div></div>
                        @endif
                        <div class="line-item"><div class="line-name fw-semibold">Total</div><div class="line-amount fw-semibold">{{ peso($booking->total_amount) }}</div></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="surface surface-pad print-hidden">
                    <div class="form-section-title">Balance summary</div>
                    <div class="review-list">
                        <div class="review-row"><span class="label">Total</span><span class="value">{{ peso($booking->total_amount) }}</span></div>
                        <div class="review-row"><span class="label">Confirmed payments</span><span class="value">{{ peso($booking->confirmed_paid) }}</span></div>
                        <div class="review-row"><span class="label">Downpayment required</span><span class="value">{{ peso($booking->downpayment_required) }}</span></div>
                        <div class="review-row"><span class="label fw-semibold">Balance</span><span class="value">{{ peso($booking->balance) }}</span></div>
                    </div>

                    <a class="btn btn-soft w-100 mt-3" href="{{ route('client.bookings.show', $booking) }}">
                        <i class="bi bi-calendar2-week"></i> Open booking
                    </a>
                </div>

                <div class="note-box mt-3 print-hidden">
                    <strong>Need a receipt?</strong> Print this page or message the studio with any questions. Payments are confirmed manually by the team.
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const receiptTemplate = document.getElementById('paymentReceiptTemplate');
    if (!receiptTemplate) {
        return;
    }

    let printArea = document.getElementById('paymentReceiptPrintArea');
    if (!printArea) {
        printArea = document.createElement('div');
        printArea.id = 'paymentReceiptPrintArea';
        document.body.appendChild(printArea);
    }

    const preparePrint = () => {
        printArea.innerHTML = receiptTemplate.innerHTML;
        document.body.classList.add('printing-payment-receipt');
    };

    const cleanupPrint = () => {
        document.body.classList.remove('printing-payment-receipt');
        printArea.innerHTML = '';
    };

    window.addEventListener('beforeprint', preparePrint);
    window.addEventListener('afterprint', cleanupPrint);
});
</script>
@endpush
