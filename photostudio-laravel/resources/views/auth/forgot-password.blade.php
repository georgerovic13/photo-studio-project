@extends('layouts.auth')

@section('title', 'Reset your password · Lumen Studio')

@section('content')
    <h1>Forgot your password?</h1>
    <p class="auth-lede">Enter the email you use for the studio and we will send a secure reset link.</p>

    <form method="POST" action="{{ route('password.email') }}" data-loading>
        @csrf

        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <button class="btn btn-primary w-100" type="submit" data-loading-label="Sending link…">
            Send reset link <i class="bi bi-send"></i>
        </button>
    </form>

    <div class="text-center mt-4">
        <a class="small" href="{{ route('login') }}"><i class="bi bi-arrow-left"></i> Back to sign in</a>
    </div>
@endsection
