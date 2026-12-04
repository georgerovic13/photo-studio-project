@extends('layouts.auth')

@section('title', 'Confirm password · Lumen Studio')

@section('content')
    <h1>Confirm your password.</h1>
    <p class="auth-lede">For your security, confirm your password before changing account security settings.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" data-loading>
        @csrf

        <div class="mb-4">
            <label class="form-label" for="password">Current password</label>
            <x-password-input id="password" name="password" autocomplete="current-password" required autofocus>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </x-password-input>
        </div>

        <button class="btn btn-primary w-100" type="submit" data-loading-label="Confirming…">
            Confirm password <i class="bi bi-arrow-right"></i>
        </button>
    </form>
@endsection
