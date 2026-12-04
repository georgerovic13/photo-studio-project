@extends('layouts.admin')

@section('title', 'Unavailable Periods — Studio manager')
@section('topbar', 'Unavailable periods')

@section('topbar-actions')
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createBlockModal">
        <i class="bi bi-plus-lg me-1"></i> Add unavailable period
    </button>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">
    <div class="block-navigation d-flex align-items-center justify-content-between">
        <div class="btn-group btn-group-sm">
            <a href="{{ route('admin.schedule-blocks.index', ['scope' => 'upcoming']) }}" class="btn {{ $scope === 'upcoming' ? 'btn-dark' : 'btn-outline-dark' }}">
                Upcoming Blocks
            </a>
            <a href="{{ route('admin.schedule-blocks.index', ['scope' => 'past']) }}" class="btn {{ $scope === 'past' ? 'btn-dark' : 'btn-outline-dark' }}">
                Past Blocks
            </a>
        </div>
        <a href="{{ route('admin.calendar.index') }}" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-calendar3 me-1"></i> View in Calendar
        </a>
    </div>

    <div class="card card-clean">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 responsive-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time Period</th>
                        <th>Reason</th>
                        <th>Created By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($blocks as $block)
                        <tr>
                            <td data-label="Date" data-mobile-order="key">
                                <div class="fw-semibold text-dark">{{ $block->block_date->format('M j, Y (D)') }}</div>
                            </td>
                            <td data-label="Time Period" data-mobile-nowrap>
                                <span class="badge bg-light text-dark border">
                                    {{ \Illuminate\Support\Carbon::parse($block->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($block->end_time)->format('g:i A') }}
                                </span>
                            </td>
                            <td data-label="Reason">
                                {{ $block->reason ?: 'No reason specified' }}
                            </td>
                            <td data-label="Created By">
                                <small class="text-muted">{{ $block->creator?->name ?? 'System' }}</small>
                            </td>
                            <td class="text-end" data-label="Actions" data-mobile-order="actions">
                                <form method="POST" action="{{ route('admin.schedule-blocks.destroy', $block) }}" class="d-inline" onsubmit="return confirm('Remove this unavailable period?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete block">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" data-label="" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-check display-6 d-block mb-2 text-muted opacity-50"></i>
                                No {{ $scope }} unavailable periods found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($blocks->hasPages())
            <div class="card-footer bg-transparent py-3">
                {{ $blocks->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal to create schedule block -->
<div class="modal fade" id="createBlockModal" tabindex="-1" aria-labelledby="createBlockModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.schedule-blocks.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="createBlockModalLabel">Add Unavailable Period</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="block_date" class="form-label">Block Date <span class="text-danger">*</span></label>
                    <input type="date" id="block_date" name="block_date" class="form-control" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="start_time" class="form-label">Start Time <span class="text-danger">*</span></label>
                        <input type="time" id="start_time" name="start_time" class="form-control" value="09:00" required step="1800">
                    </div>
                    <div class="col-6">
                        <label for="end_time" class="form-label">End Time <span class="text-danger">*</span></label>
                        <input type="time" id="end_time" name="end_time" class="form-control" value="18:00" required step="1800">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="reason" class="form-label">Reason / Notes</label>
                    <input type="text" id="reason" name="reason" class="form-control" placeholder="e.g. Studio renovation, holiday, maintenance">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Period</button>
            </div>
        </form>
    </div>
</div>
@endsection
