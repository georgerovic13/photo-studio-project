@extends('layouts.client')

@section('title', 'Profile · Lumen Studio')

@section('content')
    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">Your details</div>
                <h1>Profile</h1>
                <p>Keep your contact information current so the studio can reach you about sessions and payments.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="surface surface-pad text-center">
                    <span class="avatar avatar-xl mx-auto mb-3">{{ $user->initials }}</span>
                    <h2 style="font-size:1.25rem;" class="mb-1">{{ $user->name }}</h2>
                    <p class="small text-muted-ink mb-3">{{ $user->email }}</p>
                    <span class="badge badge-soft">Client account</span>

                    <hr class="hr-soft my-4">

                    <div class="d-grid gap-2 text-start small">
                        <div class="d-flex justify-content-between gap-2"><span class="text-muted-ink">Member since</span><span class="fw-semibold">{{ $user->created_at->format('M Y') }}</span></div>
                        <div class="d-flex justify-content-between gap-2"><span class="text-muted-ink">Phone</span><span class="fw-semibold">{{ $user->phone ?: 'Not set' }}</span></div>
                        <div class="d-flex justify-content-between gap-2"><span class="text-muted-ink">Bookings</span><span class="fw-semibold">{{ $user->bookings()->count() }}</span></div>
                    </div>
                </div>

                <div class="note-box mt-3">
                    <strong>Your data stays here.</strong> We use your contact details only to manage bookings, payments, and studio updates.
                </div>
            </div>

            <div class="col-lg-8">
                <div class="surface surface-pad">
                    <h2 style="font-size:1.25rem;">Contact information</h2>
                    <p class="small text-muted-ink mb-4">The email address is also your sign-in. Changing it updates both.</p>

                    <form method="POST" action="{{ route('client.profile.update') }}" data-loading>
                        @csrf
                        @method('PATCH')

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="first_name">First name</label>
                                <input class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name) }}" required>
                                @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="last_name">Last name</label>
                                <input class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name) }}" required>
                                @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="email">Email address</label>
                                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="phone">Phone</label>
                                <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="address">Address <span class="text-muted-ink fw-normal">(optional)</span></label>
                                <input class="form-control @error('address') is-invalid @enderror" id="address" name="address" type="text" value="{{ old('address', $user->address) }}" placeholder="Used for studio records only">
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <hr class="hr-soft my-4">

                        <h3 style="font-size:1.05rem;">Change password</h3>
                        <p class="small text-muted-ink mb-3">Leave these fields blank if you do not want to change your password.</p>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="current_password">Current password</label>
                                <x-password-input id="current_password" name="current_password" autocomplete="current-password">
                                    @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </x-password-input>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="password">New password</label>
                                <x-password-input id="password" name="password" autocomplete="new-password">
                                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </x-password-input>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="password_confirmation">Confirm new password</label>
                                <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" />
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button class="btn btn-primary" type="submit" data-loading-label="Saving changes…">
                                <i class="bi bi-check2"></i> Save changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
