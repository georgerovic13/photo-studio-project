@extends('layouts.client')

@section('title', 'Payments · Lumen Studio')

@section('content')
    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">Money matters</div>
                <h1>Payments</h1>
                <p>Every payment recorded by the studio, grouped by booking. Nothing is charged online.</p>
            </div>
            <div class="page-actions">
                <a class="btn btn-outline-ink" href="{{ route('contact') }}"><i class="bi bi-chat-left-text"></i> Ask about a payment</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Confirmed payments" :value="peso($totals['paid'])" hint="Recorded by the studio" icon="check2-circle" variant="success" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Outstanding balance" :value="peso($totals['balance'])" hint="Across active bookings" icon="wallet2" variant="warning" />
            </div>
        </div>

        <div class="surface">
            <div class="surface-header">
                <h2>Bookings &amp; payment history</h2>
                <span class="small text-muted-ink">{{ $bookings->total() }} booking{{ $bookings->total() === 1 ? '' : 's' }}</span>
            </div>

            @if ($bookings->isEmpty())
                <x-empty-state icon="credit-card" title="No payment records yet">
                    Payments appear here after the studio records your downpayment or balance.
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table data-table align-middle responsive-table">
                        <thead>
                            <tr>
                                <th>Booking</th>
                                <th>Session</th>
                                <th>Status</th>
                                <th style="min-width:150px;">Progress</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Balance</th>
                                <th style="width:44px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                <tr>
                                    <td data-label="Booking" data-mobile-order="key" data-mobile-wrap="reference">
                                        <a class="cell-title" href="{{ route('client.payments.show', $booking) }}">{{ $booking->package?->name ?? 'Build Your Own' }}</a>
                                        <span class="cell-sub font-monospace">{{ $booking->booking_reference }}</span>
                                    </td>
                                    <td data-label="Session" data-mobile-nowrap>
                                        <div class="fw-semibold">{{ $booking->session_date->format('M j, Y') }}</div>
                                        <span class="cell-sub">{{ $booking->start_label }}</span>
                                    </td>
                                    <td data-label="Status" data-mobile-order="status"><x-status-badge :status="$booking->status" /></td>
                                    <td data-label="Progress">
                                        <x-payment-progress :paid="$booking->confirmed_paid" :total="$booking->total_amount" :show-labels="false" />
                                        <span class="cell-sub">{{ $booking->payments->where('status', \App\Enums\PaymentStatus::Confirmed)->count() }} payment(s)</span>
                                    </td>
                                    <td class="text-end fw-semibold" data-label="Paid" data-mobile-nowrap>{{ peso($booking->confirmed_paid) }}</td>
                                    <td class="text-end fw-semibold" data-label="Balance" data-mobile-nowrap>{{ peso($booking->balance) }}</td>
                                    <td class="text-end" data-label="Actions" data-mobile-order="actions">
                                        <a class="btn btn-ghost btn-icon btn-xs" href="{{ route('client.payments.show', $booking) }}" aria-label="Payment details">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-top">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>

        <div class="note-box mt-4">
            <strong>How payments work.</strong> The studio records cash, GCash, or bank payments manually. Confirmed payments update your balance immediately, and you receive an email receipt. If a payment looks wrong, message the studio with the reference.
        </div>
    </div>
@endsection
