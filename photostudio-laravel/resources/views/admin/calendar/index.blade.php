@extends('layouts.admin')

@section('title', 'Studio Calendar — Studio manager')
@section('topbar', 'Studio schedule')

@section('topbar-actions')
    <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#blockModal" data-open-block-modal>
        <i class="bi bi-calendar-x me-1"></i> Add unavailable block
    </button>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-12 col-xl-9">
        <div class="card card-clean">
            <div class="card-body p-3 p-md-4">
                <div class="calendar-legend mb-3 pb-3 border-bottom" role="region" aria-label="Calendar status legend">
                    <div class="calendar-legend-items small">
                        <span class="calendar-legend-item">
                            <span class="calendar-legend-swatch" style="background-color:#1f7a5c;" aria-hidden="true"></span>
                            <span>Approved session</span>
                        </span>
                        <span class="calendar-legend-item">
                            <span class="calendar-legend-swatch" style="background-color:#c48a2c;" aria-hidden="true"></span>
                            <span>Pending review</span>
                        </span>
                        <span class="calendar-legend-item">
                            <span class="calendar-legend-swatch" style="background-color:#2b7a9b;" aria-hidden="true"></span>
                            <span>Quoted</span>
                        </span>
                        <span class="calendar-legend-item">
                            <span class="calendar-legend-swatch" style="background-color:#a9a39a;" aria-hidden="true"></span>
                            <span>Unavailable block</span>
                        </span>
                    </div>
                    <small class="text-muted">
                        <span class="calendar-click-hint-desktop">Click any date to add an unavailable period.</span>
                        <span class="calendar-click-hint-mobile">Tap any date to view its sessions.</span>
                    </small>
                </div>

                <div id="studioCalendar" data-events-url="{{ route('admin.calendar.events') }}" style="min-height: 650px;"></div>
                <section id="calendarDayEvents" class="calendar-day-events" aria-live="polite" hidden>
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <h6 id="calendarDayEventsTitle" class="mb-0 fw-semibold"></h6>
                        <button type="button" class="btn btn-outline-dark btn-sm" data-calendar-day-add-block>
                            <i class="bi bi-calendar-x me-1"></i> Add unavailable block
                        </button>
                    </div>
                    <ul id="calendarDayEventsList" class="list-unstyled d-grid gap-2 mb-0"></ul>
                </section>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-3">
        <div class="card card-clean mb-4">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-semibold">Upcoming Blocks</h6>
                <a href="{{ route('admin.schedule-blocks.index') }}" class="btn btn-link text-muted p-0 small text-decoration-none">Manage</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse ($blocks as $block)
                        <li class="list-group-item p-3">
                            <div class="fw-semibold text-dark">{{ $block->block_date->format('M j, Y (D)') }}</div>
                            <div class="small text-muted mb-1">
                                <i class="bi bi-clock me-1"></i>{{ \Illuminate\Support\Carbon::parse($block->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($block->end_time)->format('g:i A') }}
                            </div>
                            <div class="small text-muted">{{ $block->reason ?: 'No reason noted' }}</div>
                        </li>
                    @empty
                        <li class="list-group-item p-3 text-center text-muted small">
                            No upcoming unavailable blocks scheduled.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="card card-clean">
            <div class="card-body p-3">
                <h6 class="fw-semibold mb-2">Calendar Tip</h6>
                <p class="text-muted small mb-0">
                    Approved bookings strictly guard their time ranges using PostgreSQL exclusion constraints.
                    Unavailable blocks inform the booking wizard so clients cannot choose overlapping slots.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Modal to add schedule block from calendar -->
<div class="modal fade" id="blockModal" tabindex="-1" aria-labelledby="blockModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.schedule-blocks.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="blockModalLabel">Add Unavailable Period</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="blockDate" class="form-label">Block Date <span class="text-danger">*</span></label>
                    <input type="date" id="blockDate" name="block_date" class="form-control" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="blockStartTime" class="form-label">Start Time <span class="text-danger">*</span></label>
                        <input type="time" id="blockStartTime" name="start_time" class="form-control" value="09:00" required step="1800">
                    </div>
                    <div class="col-6">
                        <label for="blockEndTime" class="form-label">End Time <span class="text-danger">*</span></label>
                        <input type="time" id="blockEndTime" name="end_time" class="form-control" value="18:00" required step="1800">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="blockReason" class="form-label">Reason</label>
                    <input type="text" id="blockReason" name="reason" class="form-control" placeholder="e.g. Studio maintenance, holiday, private shoot">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Unavailable Period</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/calendar.js'])
@endpush
