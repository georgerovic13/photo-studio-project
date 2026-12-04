@extends('layouts.auth')

@section('title', 'Two-factor verification · Lumen Studio')

@section('content')
    <h1>Verify it’s you.</h1>
    <p class="auth-lede">Enter the code from your authenticator app to continue.</p>

    <form method="POST" action="{{ route('two-factor.login.store') }}" data-loading>
        @csrf

        <div class="mb-3" data-two-factor-code-group>
            <label class="form-label" for="code">Authentication code</label>
            <input class="form-control @error('code') is-invalid @enderror" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus>
            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3" data-two-factor-recovery-group hidden>
            <label class="form-label" for="recovery_code">Recovery code</label>
            <input class="form-control @error('recovery_code') is-invalid @enderror" id="recovery_code" name="recovery_code" type="text" autocomplete="one-time-code" disabled>
            @error('recovery_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <button class="btn btn-primary w-100" type="submit" data-loading-label="Verifying…">
            Continue <i class="bi bi-arrow-right"></i>
        </button>
    </form>

    <div class="text-center mt-3">
        <button class="btn btn-link btn-sm" type="button" data-two-factor-toggle>
            Use a recovery code instead
        </button>
    </div>

    <div class="auth-divider">Need to start again?</div>
    <a class="btn btn-outline-ink w-100" href="{{ route('login') }}">Return to sign in</a>
@endsection
