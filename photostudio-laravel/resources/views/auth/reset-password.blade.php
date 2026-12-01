@extends('layouts.auth')

@section('title', 'Choose a new password · Lumen Studio')

@section('content')
    <h1>Choose a new password.</h1>
    <p class="auth-lede">Make it something you have not used before. You will be signed in with it from now on.</p>

    <form method="POST" action="{{ route('password.store') }}" data-loading>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $request->query('email')) }}" autocomplete="email" required readonly>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">New password</label>
            <x-password-input id="password" name="password" autocomplete="new-password" required autofocus>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">At least 8 characters.</div>
            </x-password-input>
        </div>

        <div class="mb-4">
            <label class="form-label" for="password_confirmation">Confirm new password</label>
            <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" required />
        </div>

        <button class="btn btn-primary w-100" type="submit" data-loading-label="Saving password…">
            Save new password <i class="bi bi-check2"></i>
        </button>
    </form>
@endsection
