@extends('layouts.auth')

@section('title', 'Sign in · Lumen Studio')

@section('content')
    <h1>Welcome back.</h1>
    <p class="auth-lede">Sign in to follow your sessions, quotations, and payments in one calm place.</p>

    <form method="POST" action="{{ route('login.store') }}" data-loading>
        @csrf

        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label" for="password">Password</label>
                <a class="small" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <x-password-input id="password" name="password" autocomplete="current-password" required>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </x-password-input>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
            <label class="form-check-label small" for="remember">Keep me signed in on this device</label>
        </div>

        <button class="btn btn-primary w-100" type="submit" data-loading-label="Signing in…">
            Sign in <i class="bi bi-arrow-right"></i>
        </button>
    </form>

    <div class="mt-3">
        <button class="btn btn-outline-ink w-100" type="button" data-passkey-login>
            <i class="bi bi-fingerprint"></i> Sign in with a passkey
        </button>
        <div class="alert alert-danger mt-3 mb-0" role="alert" data-passkey-error hidden></div>
        <p class="small text-muted-ink text-center mt-2 mb-0" data-passkey-unsupported hidden>
            Passkeys are not supported in this browser.
        </p>
    </div>

    <div class="auth-divider">New to the studio?</div>

    <div class="text-center">
        <a href="{{ route('register') }}" class="btn btn-outline-ink w-100">
            <i class="bi bi-person-plus"></i> Create a client account
        </a>
    </div>

    <p class="small text-muted-ink text-center mt-4 mb-0">
        By continuing you agree to the studio's booking terms. Payments are arranged directly with the studio.
    </p>
@endsection
