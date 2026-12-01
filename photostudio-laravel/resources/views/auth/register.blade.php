@extends('layouts.auth')

@section('title', 'Create an account · Lumen Studio')

@section('content')
    <h1>Let's get you booked.</h1>
    <p class="auth-lede">Create a client account to request sessions, accept quotations, and keep every update in one place.</p>

    <form method="POST" action="{{ route('register.store') }}" data-loading>
        @csrf

        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="first_name">First name</label>
                <input class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" autocomplete="given-name" required autofocus>
                @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="last_name">Last name</label>
                <input class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" autocomplete="family-name" required>
                @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="phone">Phone <span class="text-muted-ink fw-normal">(optional)</span></label>
                <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="text" value="{{ old('phone') }}" autocomplete="tel" placeholder="+63 917 000 0000">
                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="password">Password</label>
                <x-password-input id="password" name="password" autocomplete="new-password" required>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">At least 8 characters.</div>
                </x-password-input>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" required />
            </div>
        </div>

        <div class="form-check my-4">
            <input class="form-check-input @error('terms') is-invalid @enderror" id="terms" name="terms" type="checkbox" value="1" @checked(old('terms')) required>
            <label class="form-check-label small" for="terms">
                I understand sessions are confirmed by the studio and payments are arranged offline.
            </label>
            @error('terms') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <button class="btn btn-primary w-100" type="submit" data-loading-label="Creating your account…">
            Create account <i class="bi bi-arrow-right"></i>
        </button>
    </form>

    <div class="auth-divider">Already have an account?</div>

    <div class="text-center">
        <a href="{{ route('login') }}" class="btn btn-outline-ink w-100">
            <i class="bi bi-box-arrow-in-right"></i> Sign in
        </a>
    </div>
@endsection
