@extends('layouts.client')

@section('title', 'My dashboard · Lumen Studio')

@section('content')
    @php
        $upcoming = $overview['upcoming'];
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    @endphp

    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">Client workspace</div>
                <h1>{{ $greeting }}, {{ auth()->user()->first_name }}.</h1>
                <p>{{ $overview['totalBookings'] }} booking{{ $overview['totalBookings'] === 1 ? '' : 's' }} on your account · {{ $overview['balance'] === '0.00' ? 'everything settled' : peso($overview['balance']).' remaining balance' }}.</p>
            </div>
            <div class="page-actions">
                <a class="btn btn-primary" href="{{ route('client.bookings.create') }}">
                    <i class="bi bi-calendar2-plus"></i> Book a session
                </a>
                <a class="btn btn-outline-ink" href="{{ route('packages.index') }}">Browse packages</a>
            </div>
        </div>

        @if ($overview['quoted'] > 0)
            <div class="alert alert-info mb-4">
                <i class="bi bi-file-earmark-text-fill"></i>
                <div>
                    <strong>You have a quotation waiting.</strong>
                    Review the amount and respond from your booking so the studio can lock in the slot.
                    <a class="fw-semibold" href="{{ route('client.bookings.index', ['status' => 'quoted']) }}">Open quotations</a>
                </div>
            </div>
        @endif

        @if ($upcoming)
            <div class="session-highlight mb-4">
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <div class="session-date-block">
                        <div class="month">{{ $upcoming->session_date->format('M') }}</div>
                        <div class="day">{{ $upcoming->session_date->format('j') }}</div>
                        <div class="small" style="color:rgba(243,234,220,.55);">{{ $upcoming->session_date->format('D') }}</div>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="eyebrow" style="color:#d9bd8a;">Your next session</span>
                            <x-status-badge :status="$upcoming->status" />
                        </div>
                        <h2 class="session-title">{{ $upcoming->package?->name ?? 'Build Your Own session' }}</h2>
                        <div class="session-meta">
                            <i class="bi bi-clock me-1"></i>{{ $upcoming->start_label }} – {{ $upcoming->end_label }}
                            <span class="mx-2 opacity-50">·</span>
                            <i class="bi bi-hourglass-split me-1"></i>{{ $upcoming->formatted_duration }}
                            <span class="mx-2 opacity-50">·</span>
                            <i class="bi bi-hash me-1"></i>{{ $upcoming->booking_reference }}
                        </div>
                    </div>
                    <div class="ms-lg-auto d-flex flex-column gap-2 w-100" style="max-width:260px;">
                        <x-payment-progress :paid="$upcoming->confirmed_paid" :total="$upcoming->total_amount" :show-labels="false" />
                        <a class="btn btn-soft btn-sm" href="{{ route('client.bookings.show', $upcoming) }}">
                            View booking <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        @else
            <div class="surface mb-4">
                <div class="row g-0 align-items-center">
                    <div class="col-md-8">
                        <div class="surface-body">
                            <div class="eyebrow mb-2">Your next chapter</div>
                            <h2 style="font-size:1.5rem;">Nothing on the calendar yet.</h2>
                            <p class="text-muted-ink mb-3">Start from a package or build a session with only the services you need. You will see the final estimate before you submit.</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-primary btn-sm" href="{{ route('client.bookings.create') }}">Plan a session</a>
                                <a class="btn btn-outline-ink btn-sm" href="{{ route('packages.index') }}">See packages</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 d-none d-md-block">
                        <div class="p-3">
                            <div class="package-cover cover-sage" style="aspect-ratio:4/3;border-radius:12px;">
                                <span class="cover-label">Daylight studio</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Pending review" :value="$overview['pending']" hint="The studio is checking availability" icon="hourglass-split" variant="warning" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Quotations" :value="$overview['quoted']" hint="Waiting for your response" icon="file-earmark-text" variant="info" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Balance" :value="peso($overview['balance'])" hint="Across active bookings" icon="wallet2" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-stat-card label="Total bookings" :value="$overview['totalBookings']" hint="Since you joined" icon="journal-check" variant="success" />
            </div>
        </div>

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="surface">
                    <div class="surface-header">
                        <h2>Recent bookings</h2>
                        <a class="btn btn-ghost btn-xs" href="{{ route('client.bookings.index') }}">View all <i class="bi bi-arrow-right"></i></a>
                    </div>

                    @if ($overview['recentBookings']->isEmpty())
                        <x-empty-state icon="calendar2-plus" title="Your first booking starts here">
                            Browse the packages or build a session from individual services.
                        </x-empty-state>
                    @else
                        <div class="table-responsive">
                            <table class="table data-table responsive-table">
                                <thead>
                                    <tr>
                                        <th>Session</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th class="text-end">Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($overview['recentBookings'] as $booking)
                                        <tr>
                                            <td data-label="Session" data-mobile-order="key">
                                                <a class="cell-title" href="{{ route('client.bookings.show', $booking) }}">{{ $booking->package?->name ?? 'Build Your Own' }}</a>
                                                <span class="cell-sub">{{ $booking->booking_reference }}</span>
                                            </td>
                                            <td data-label="Date" data-mobile-nowrap>
                                                <div class="fw-semibold">{{ $booking->session_date->format('M j, Y') }}</div>
                                                <span class="cell-sub">{{ $booking->start_label }}</span>
                                            </td>
                                            <td data-label="Status" data-mobile-order="status"><x-status-badge :status="$booking->status" /></td>
                                            <td class="text-end fw-semibold" data-label="Total" data-mobile-nowrap>{{ peso($booking->total_amount) }}</td>
                                            <td class="text-end" data-label="Actions" data-mobile-order="actions">
                                                <a class="btn btn-ghost btn-icon btn-xs" href="{{ route('client.bookings.show', $booking) }}" aria-label="Open booking">
                                                    <i class="bi bi-chevron-right"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-xl-4">
                <div class="surface mb-3">
                    <div class="surface-header"><h2>Quick actions</h2></div>
                    <div class="surface-body d-grid gap-2">
                        <a class="quick-action" href="{{ route('client.bookings.create') }}">
                            <span class="qa-icon"><i class="bi bi-calendar2-plus"></i></span>
                            <span><strong>Request a session</strong><span>Choose a package or build your own</span></span>
                        </a>
                        <a class="quick-action" href="{{ route('client.payments.index') }}">
                            <span class="qa-icon"><i class="bi bi-receipt"></i></span>
                            <span><strong>Payment history</strong><span>See recorded payments and balances</span></span>
                        </a>
                        <a class="quick-action" href="{{ route('client.profile.edit') }}">
                            <span class="qa-icon"><i class="bi bi-person-gear"></i></span>
                            <span><strong>Profile details</strong><span>Keep your contact information current</span></span>
                        </a>
                    </div>
                </div>

                <div class="note-box">
                    <strong>Need to move a session?</strong> Rescheduling is handled by the studio. Message us early and we will check the next available slot with you.
                </div>
            </div>
        </div>
    </div>
@endsection
