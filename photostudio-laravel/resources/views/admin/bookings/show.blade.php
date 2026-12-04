@extends('layouts.admin')

@section('title', 'Booking '.$booking->booking_reference.' — Studio manager')
@section('topbar', 'Booking details')

@section('topbar-actions')
    <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-dark btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to bookings
    </a>
@endsection

@section('content')
<div class="row g-4">
    <!-- Main content column -->
    <div class="col-12 col-xl-8">
        <!-- Booking Overview Header Card -->
        <div class="card card-clean mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div>
                        <span class="text-muted small">Reference number</span>
                        <h4 class="mb-0 font-monospace fw-bold">{{ $booking->booking_reference }}</h4>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <x-status-badge :status="$booking->status" />
                        <span class="badge bg-light text-dark border">{{ $booking->booking_type->label() }}</span>
                    </div>
                </div>

                <div class="row g-3 py-3 border-top border-bottom">
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Session Date</div>
                        <div class="fw-semibold text-dark">{{ $booking->session_date->format('M j, Y (l)') }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Time Slot</div>
                        <div class="fw-semibold text-dark">{{ $booking->start_label }} – {{ $booking->end_label }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Duration</div>
                        <div class="fw-semibold text-dark">{{ $booking->formatted_duration }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Downpayment Req.</div>
                        <div class="fw-semibold text-dark">{{ peso($booking->downpayment_required) }}</div>
                    </div>
                </div>

                <!-- Admin Action Control Bar -->
                <div class="d-flex flex-wrap gap-2 pt-3">
                    @if ($booking->status === \App\Enums\BookingStatus::Pending)
                        <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}" class="d-inline" onsubmit="return confirm('Approve booking and lock schedule slot?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="bi bi-check-lg me-1"></i> Approve Booking
                            </button>
                        </form>

                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#quoteModal">
                            <i class="bi bi-file-earmark-text me-1"></i> Custom Quote
                        </button>

                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle me-1"></i> Reject
                        </button>
                    @endif

                    @if ($booking->status === \App\Enums\BookingStatus::Approved)
                        <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#rescheduleModal">
                            <i class="bi bi-calendar-event me-1"></i> Reschedule
                        </button>

                        <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}" class="d-inline" onsubmit="return confirm('Mark this photoshoot session as completed?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-award me-1"></i> Mark Completed
                            </button>
                        </form>

                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal">
                            <i class="bi bi-slash-circle me-1"></i> Cancel Session
                        </button>
                    @endif

                    <button type="button" class="btn btn-outline-success btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                        <i class="bi bi-credit-card me-1"></i> Record Payment
                    </button>
                </div>
            </div>
        </div>

        <!-- Package & Service Breakdown (Snapshot) -->
        <div class="card card-clean mb-4">
            <div class="card-header bg-transparent py-3">
                <h5 class="card-title mb-0 fw-semibold">Itemized Booking Breakdown</h5>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 responsive-table">
                    <thead class="table-light">
                        <tr>
                            <th>Item / Service</th>
                            <th>Unit Price</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Duration</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($booking->package)
                            <tr>
                                <td data-label="Item / Service" data-mobile-order="key">
                                    <div class="fw-semibold text-dark">{{ $booking->package->name }}</div>
                                    <span class="badge bg-secondary-subtle text-secondary border">Base Package</span>
                                </td>
                                <td data-label="Unit Price" data-mobile-nowrap>{{ peso($booking->package->price) }}</td>
                                <td class="text-center" data-label="Qty" data-mobile-nowrap>1</td>
                                <td class="text-center" data-label="Duration" data-mobile-nowrap>{{ format_duration($booking->package->duration_minutes) }}</td>
                                <td class="text-end fw-semibold" data-label="Line Total" data-mobile-nowrap>{{ peso($booking->package->price) }}</td>
                            </tr>
                        @endif

                        @forelse ($booking->lineItems as $item)
                            <tr>
                                <td data-label="Item / Service" data-mobile-order="key">
                                    <div class="fw-medium text-dark">{{ $item->service_name }}</div>
                                    @if ($item->is_package_inclusion)
                                        <span class="badge bg-success-subtle text-success border">Included in package</span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border">Client add-on</span>
                                    @endif
                                </td>
                                <td data-label="Unit Price" data-mobile-nowrap>{{ peso($item->unit_price) }}</td>
                                <td class="text-center" data-label="Qty" data-mobile-nowrap>{{ $item->quantity }}</td>
                                <td class="text-center" data-label="Duration" data-mobile-nowrap>{{ $item->duration_minutes > 0 ? format_duration($item->duration_minutes * $item->quantity) : '—' }}</td>
                                <td class="text-end fw-semibold" data-label="Line Total" data-mobile-nowrap>{{ peso($item->line_total) }}</td>
                            </tr>
                        @empty
                            @if (! $booking->package)
                                <tr>
                                    <td colspan="5" data-label="" class="text-center py-3 text-muted">No line items recorded.</td>
                                </tr>
                            @endif
                        @endforelse

                        @if ((float) $booking->custom_quote_amount > 0)
                            <tr class="table-info">
                                <td colspan="4" data-label="Custom Admin Quotation">
                                    <div class="fw-semibold">Custom Admin Quotation</div>
                                    <small class="text-muted">Approved off-catalog service request</small>
                                </td>
                                <td class="text-end fw-semibold" data-label="Amount" data-mobile-nowrap>{{ peso($booking->custom_quote_amount) }}</td>
                            </tr>
                        @endif

                        @if ((float) $booking->discount_amount > 0)
                            <tr class="table-warning">
                                <td colspan="4" data-label="Admin Discount">
                                    <div class="fw-semibold">Admin Discount</div>
                                </td>
                                <td class="text-end fw-semibold text-danger" data-label="Amount" data-mobile-nowrap>- {{ peso($booking->discount_amount) }}</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot class="border-top">
                        <tr>
                            <td colspan="4" data-label="Total Amount" class="text-end fw-bold fs-6">Total Amount:</td>
                            <td class="text-end fw-bold fs-6 text-primary" data-label="Amount" data-mobile-nowrap>{{ peso($booking->total_amount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Preferences & Special Requests -->
        <div class="card card-clean mb-4">
            <div class="card-header bg-transparent py-3">
                <h5 class="card-title mb-0 fw-semibold">Client Preferences & Notes</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="text-muted small">Photography Theme / Concept</div>
                        <div class="fw-medium text-dark">{{ $booking->preferences['theme'] ?? 'None specified' }}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small">Backdrop / Lighting Mood</div>
                        <div class="fw-medium text-dark">{{ $booking->preferences['backdrop'] ?? 'Standard studio setup' }}</div>
                    </div>
                    @if (isset($booking->preferences['poses']))
                        <div class="col-12">
                            <div class="text-muted small">Pose / Shot Ideas</div>
                            <div class="fw-medium text-dark">{{ $booking->preferences['poses'] }}</div>
                        </div>
                    @endif
                    <div class="col-12">
                        <div class="text-muted small">Special Requests & Inquiries</div>
                        <div class="p-3 bg-light rounded text-dark">{{ $booking->special_requests ?: 'No special requests submitted.' }}</div>
                    </div>
                    @if ($booking->admin_notes)
                        <div class="col-12">
                            <div class="text-muted small">Internal Admin Notes</div>
                            <div class="p-3 bg-warning-subtle border border-warning-subtle rounded text-dark">{{ $booking->admin_notes }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>

    <!-- Sidebar details column -->
    <div class="col-12 col-xl-4">
        <!-- Client Profile Card -->
        <div class="card card-clean mb-4">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fw-semibold">Client Information</h5>
                <a href="{{ route('admin.clients.show', $booking->client) }}" class="btn btn-outline-dark btn-sm">Profile</a>
            </div>
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar bg-primary text-white fs-5 fw-bold" style="width:48px;height:48px;border-radius:50%;display:grid;place-items:center;">
                        {{ $booking->client->initials }}
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold">{{ $booking->client->name }}</h6>
                        <span class="badge bg-light text-muted border">Client</span>
                    </div>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block">Email Address</small>
                    <a href="mailto:{{ $booking->client->email }}" class="text-dark text-decoration-none">
                        <i class="bi bi-envelope me-1 text-muted"></i> {{ $booking->client->email }}
                    </a>
                </div>
                <div class="mb-2">
                    <small class="text-muted d-block">Phone Number</small>
                    <a href="tel:{{ $booking->client->phone }}" class="text-dark text-decoration-none">
                        <i class="bi bi-telephone me-1 text-muted"></i> {{ $booking->client->phone ?? 'Not provided' }}
                    </a>
                </div>
                <div>
                    <small class="text-muted d-block">Address</small>
                    <div class="text-dark small">{{ $booking->client->address ?? 'Not provided' }}</div>
                </div>
            </div>
        </div>

        <!-- Payment Balance Card -->
        <div class="card card-clean mb-4">
            <div class="card-header bg-transparent py-3">
                <h5 class="card-title mb-0 fw-semibold">Payment Status</h5>
            </div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Amount:</span>
                    <span class="fw-bold">{{ peso($booking->total_amount) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Downpayment (30%):</span>
                    <span>{{ peso($booking->downpayment_required) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Confirmed Paid:</span>
                    <span class="text-success fw-semibold">{{ peso($booking->confirmed_paid) }}</span>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top">
                    <span class="fw-semibold">Remaining Balance:</span>
                    <span class="fw-bold fs-5 {{ $booking->balance > 0 ? 'text-danger' : 'text-success' }}">
                        {{ peso($booking->balance) }}
                    </span>
                </div>

                @php($paidPercent = $booking->total_amount > 0 ? min(100, round(($booking->confirmed_paid / (float) $booking->total_amount) * 100)) : 0)
                <div class="progress mt-3" style="height: 8px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $paidPercent }}%;" aria-valuenow="{{ $paidPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <small class="text-muted text-center d-block mt-1">{{ $paidPercent }}% collected</small>
            </div>
        </div>

        <!-- Recorded Payments List -->
        <div class="card card-clean">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-semibold">Payment Records</h6>
                <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse ($booking->payments as $payment)
                        <li class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold text-dark">{{ peso($payment->amount) }}</span>
                                <span class="badge bg-{{ $payment->status->badge() }}-subtle text-{{ $payment->status->badge() }} border">
                                    {{ $payment->status->label() }}
                                </span>
                            </div>
                            <div class="small text-muted mb-1">
                                <i class="bi bi-credit-card me-1"></i>{{ $payment->method->label() }}
                                @if($payment->reference_no) · Ref: <code>{{ $payment->reference_no }}</code> @endif
                            </div>
                            <small class="text-muted d-block">{{ $payment->payment_date->format('M j, Y') }}</small>
                        </li>
                    @empty
                        <li class="list-group-item p-4 text-center text-muted small">
                            No payments recorded for this booking yet.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- MODALS -->
<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.bookings.reject', $booking) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title" id="rejectModalLabel">Reject Booking Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">You may provide a reason to include in the client's update.</p>
                <div class="mb-3">
                    <label for="rejectReason" class="form-label">Rejection Reason <span class="text-muted">(optional)</span></label>
                    <textarea id="rejectReason" name="reason" rows="3" class="form-control" placeholder="e.g. The studio is scheduled for maintenance during this time slot..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<!-- Reschedule Modal -->
<div class="modal fade" id="rescheduleModal" tabindex="-1" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.bookings.reschedule', $booking) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title" id="rescheduleModalLabel">Reschedule Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="session_date" class="form-label">New Session Date <span class="text-danger">*</span></label>
                    <input type="date" id="session_date" name="session_date" class="form-control" value="{{ $booking->session_date->format('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label for="start_time" class="form-label">New Start Time <span class="text-danger">*</span></label>
                    <input type="time" id="start_time" name="start_time" class="form-control" value="{{ \Illuminate\Support\Carbon::parse($booking->start_time)->format('H:i') }}" required step="1800">
                    <div class="form-text">Duration remains {{ $booking->formatted_duration }}. Server will recalculate end time and re-verify studio availability.</div>
                </div>
                <div class="mb-3">
                    <label for="reschedule_notes" class="form-label">Reschedule Notes</label>
                    <textarea id="reschedule_notes" name="reschedule_notes" rows="2" class="form-control" placeholder="Optional explanation for the client..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Reschedule</button>
            </div>
        </form>
    </div>
</div>

<!-- Custom Quotation Modal -->
<div class="modal fade" id="quoteModal" tabindex="-1" aria-labelledby="quoteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.bookings.quote', $booking) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title" id="quoteModalLabel">Send Custom Quotation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Quote an off-catalog custom fee for special requests. The booking status will move to <code>Quoted</code> and await client confirmation.</p>
                <div class="mb-3">
                    <label for="custom_quote_amount" class="form-label">Custom Quote Amount (₱ PHP) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">₱</span>
                        <input type="number" id="custom_quote_amount" name="custom_quote_amount" step="0.01" min="1" class="form-control" required value="{{ old('custom_quote_amount', $booking->custom_quote_amount > 0 ? $booking->custom_quote_amount : '') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="discount_amount" class="form-label">Discount Amount (₱ PHP)</label>
                    <div class="input-group">
                        <span class="input-group-text">₱</span>
                        <input type="number" id="discount_amount" name="discount_amount" step="0.01" min="0" class="form-control" value="{{ old('discount_amount', $booking->discount_amount) }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Send Quotation</button>
            </div>
        </form>
    </div>
</div>

<!-- Cancel Session Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title" id="cancelModalLabel">Cancel Booking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-danger small">Are you sure you want to cancel this booking? The slot will be freed up in the calendar and the client will be notified.</p>
                <div class="mb-3">
                    <label for="cancelReason" class="form-label">Cancellation Reason</label>
                    <textarea id="cancelReason" name="reason" rows="2" class="form-control" placeholder="Optional cancellation reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-labelledby="recordPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.payments.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            <div class="modal-header">
                <h5 class="modal-title" id="recordPaymentModalLabel">Record Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    Remaining Balance: <strong>{{ peso($booking->balance) }}</strong>
                </div>
                <div class="mb-3">
                    <label for="payAmount" class="form-label">Payment Amount (₱ PHP) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">₱</span>
                        <input type="number" id="payAmount" name="amount" step="0.01" min="1" class="form-control" value="{{ $booking->balance > 0 ? $booking->balance : '' }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="payMethod" class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select id="payMethod" name="method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="gcash">GCash</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="payDate" class="form-label">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" id="payDate" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="payRef" class="form-label">Reference Number</label>
                    <input type="text" id="payRef" name="reference_no" class="form-control" placeholder="e.g. GCash ref or bank transaction ID">
                </div>
                <div class="mb-3">
                    <label for="payNotes" class="form-label">Notes</label>
                    <textarea id="payNotes" name="notes" rows="2" class="form-control" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Record Payment</button>
            </div>
        </form>
    </div>
</div>
@endsection
