@extends('layouts.admin')

@section('title', 'Studio Settings — Studio manager')
@section('topbar', 'Studio settings')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')

            <!-- Studio Identity Card -->
            <div class="card card-clean mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="card-title mb-0 fw-semibold">Studio Profile & Contact Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="studio_name" class="form-label">Studio Name <span class="text-danger">*</span></label>
                            <input type="text" id="studio_name" name="studio_name" class="form-control @error('studio_name') is-invalid @enderror" value="{{ old('studio_name', $settings['studio_name'] ?? '') }}" required>
                            @error('studio_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="studio_email" class="form-label">Studio Email Address <span class="text-danger">*</span></label>
                            <input type="email" id="studio_email" name="studio_email" class="form-control @error('studio_email') is-invalid @enderror" value="{{ old('studio_email', $settings['studio_email'] ?? '') }}" required>
                            @error('studio_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="studio_phone" class="form-label">Studio Phone / Mobile <span class="text-danger">*</span></label>
                            <input type="text" id="studio_phone" name="studio_phone" class="form-control @error('studio_phone') is-invalid @enderror" value="{{ old('studio_phone', $settings['studio_phone'] ?? '') }}" required>
                            @error('studio_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="studio_address" class="form-label">Physical Studio Address <span class="text-danger">*</span></label>
                            <input type="text" id="studio_address" name="studio_address" class="form-control @error('studio_address') is-invalid @enderror" value="{{ old('studio_address', $settings['studio_address'] ?? '') }}" required>
                            @error('studio_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="studio_facebook" class="form-label">Facebook Page / Profile URL</label>
                            <input type="text" id="studio_facebook" name="studio_facebook" class="form-control @error('studio_facebook') is-invalid @enderror" value="{{ old('studio_facebook', $settings['studio_facebook'] ?? '') }}" placeholder="https://www.facebook.com/yourstudio">
                            <div class="form-text">Displayed on the public Contact page and footer so clients can message you directly.</div>
                            @error('studio_facebook') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="about_text" class="form-label">About the Studio</label>
                            <textarea id="about_text" name="about_text" rows="3" class="form-control @error('about_text') is-invalid @enderror">{{ old('about_text', $settings['about_text'] ?? '') }}</textarea>
                            <div class="form-text">Displayed on the public About page and footer.</div>
                            @error('about_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Operating Hours & Scheduling Rules -->
            <div class="card card-clean mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="card-title mb-0 fw-semibold">Operating Schedule & Booking Availability Rules</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="business_open_time" class="form-label">Studio Opening Time <span class="text-danger">*</span></label>
                            <input type="time" id="business_open_time" name="business_open_time" class="form-control @error('business_open_time') is-invalid @enderror" value="{{ old('business_open_time', $settings['business_open_time'] ?? '09:00') }}" required step="1800">
                            @error('business_open_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="business_close_time" class="form-label">Studio Closing Time <span class="text-danger">*</span></label>
                            <input type="time" id="business_close_time" name="business_close_time" class="form-control @error('business_close_time') is-invalid @enderror" value="{{ old('business_close_time', $settings['business_close_time'] ?? '18:00') }}" required step="1800">
                            @error('business_close_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label d-block">Available Operating Days <span class="text-danger">*</span></label>
                            @php
                                $selectedDays = explode(',', (string) old('available_days_str', $settings['available_days'] ?? '1,2,3,4,5,6'));
                                $daysList = [
                                    0 => 'Sunday',
                                    1 => 'Monday',
                                    2 => 'Tuesday',
                                    3 => 'Wednesday',
                                    4 => 'Thursday',
                                    5 => 'Friday',
                                    6 => 'Saturday',
                                ];
                            @endphp
                            <div class="d-flex flex-wrap gap-3 p-3 bg-light rounded">
                                @foreach ($daysList as $num => $dayName)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="available_days[]" value="{{ $num }}" id="day_{{ $num }}" @checked(in_array((string)$num, $selectedDays, true))>
                                        <label class="form-check-label" for="day_{{ $num }}">{{ $dayName }}</label>
                                    </div>
                                @endforeach
                            </div>
                            @error('available_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-3">
                            <label for="slot_interval_minutes" class="form-label">Slot Interval (minutes) <span class="text-danger">*</span></label>
                            <input type="number" id="slot_interval_minutes" name="slot_interval_minutes" min="15" max="120" step="15" class="form-control @error('slot_interval_minutes') is-invalid @enderror" value="{{ old('slot_interval_minutes', $settings['slot_interval_minutes'] ?? 30) }}" required>
                            <div class="form-text">e.g. 30 = slots start at :00 and :30.</div>
                            @error('slot_interval_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-3">
                            <label for="cleanup_buffer_minutes" class="form-label">Cleanup Buffer (minutes) <span class="text-danger">*</span></label>
                            <input type="number" id="cleanup_buffer_minutes" name="cleanup_buffer_minutes" min="0" max="120" step="15" class="form-control @error('cleanup_buffer_minutes') is-invalid @enderror" value="{{ old('cleanup_buffer_minutes', $settings['cleanup_buffer_minutes'] ?? 30) }}" required>
                            <div class="form-text">Buffer after session finish time for cleanup.</div>
                            @error('cleanup_buffer_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-3">
                            <label for="min_lead_days" class="form-label">Minimum Lead Time (days) <span class="text-danger">*</span></label>
                            <input type="number" id="min_lead_days" name="min_lead_days" min="0" max="30" class="form-control @error('min_lead_days') is-invalid @enderror" value="{{ old('min_lead_days', $settings['min_lead_days'] ?? 2) }}" required>
                            <div class="form-text">Days required between booking and session date.</div>
                            @error('min_lead_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-3">
                            <label for="max_advance_days" class="form-label">Max Advance Window (days) <span class="text-danger">*</span></label>
                            <input type="number" id="max_advance_days" name="max_advance_days" min="7" max="365" class="form-control @error('max_advance_days') is-invalid @enderror" value="{{ old('max_advance_days', $settings['max_advance_days'] ?? 120) }}" required>
                            <div class="form-text">How far in advance clients can reserve slots.</div>
                            @error('max_advance_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial & Policy Settings -->
            <div class="card card-clean mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="card-title mb-0 fw-semibold">Payment & Cancellation Policies</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="downpayment_percent" class="form-label">Downpayment Requirement (%) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" id="downpayment_percent" name="downpayment_percent" min="0" max="100" class="form-control @error('downpayment_percent') is-invalid @enderror" value="{{ old('downpayment_percent', $settings['downpayment_percent'] ?? 30) }}" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <div class="form-text">Percentage required to reserve an approved booking slot.</div>
                            @error('downpayment_percent') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="cancellation_cutoff_hours" class="form-label">Client Cancellation Cutoff (hours) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" id="cancellation_cutoff_hours" name="cancellation_cutoff_hours" min="0" max="336" class="form-control @error('cancellation_cutoff_hours') is-invalid @enderror" value="{{ old('cancellation_cutoff_hours', $settings['cancellation_cutoff_hours'] ?? 48) }}" required>
                                <span class="input-group-text">hours</span>
                            </div>
                            <div class="form-text">Hours before session time where clients can self-cancel.</div>
                            @error('cancellation_cutoff_hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-5">
                <button type="submit" class="btn btn-primary px-5 py-2">
                    <i class="bi bi-check2-circle me-1"></i> Save Studio Settings
                </button>
            </div>
        </form>

            <form method="POST" action="{{ route('admin.settings.password') }}" data-loading data-loading-label="Saving changes…">
                @csrf
                @method('PUT')

                <div class="card card-clean mb-4">
                    <div class="card-header bg-transparent py-3">
                        <h5 class="card-title mb-0 fw-semibold">Change Password</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="small text-muted-ink mb-4">Enter your current password, then choose a new password with at least 12 characters, mixed case, a number, and a symbol.</p>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="current_password">Current Password</label>
                                <x-password-input id="current_password" name="current_password" autocomplete="current-password" required>
                                    @error('current_password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </x-password-input>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password">New Password</label>
                                <x-password-input id="password" name="password" autocomplete="new-password" minlength="12" required>
                                    @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </x-password-input>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password_confirmation">Confirm New Password</label>
                                <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="12" required />
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent d-flex justify-content-end py-3">
                        <button type="submit" class="btn btn-primary px-5 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
    </div>
</div>
@endsection
