<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head-tags')
</head>
<body class="auth-body">

<div class="auth-page">
    <aside class="auth-aside">
        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none" style="color:#f5ede0;">
            <span style="width:40px;height:40px;border-radius:12px;background:#f3e8d7;color:#23211d;display:inline-grid;place-items:center;font-family:'Fraunces',Georgia,serif;font-size:1.2rem;font-weight:600;">L</span>
            <span style="font-family:'Fraunces',Georgia,serif;font-size:1.2rem;font-weight:600;">Lumen Studio</span>
        </a>

        <div>
            <div class="eyebrow mb-3" style="color:#e6c88f;">A quieter kind of photo studio</div>
            <blockquote>“They made the whole process feel calm, personal, and completely ours.”</blockquote>
            <div class="d-flex align-items-center gap-3 mt-4">
                <span class="avatar" style="background:rgba(255,255,255,.14);color:#f5ede0;">MR</span>
                <div>
                    <div class="small fw-semibold" style="color:#f5ede0;">Mara &amp; Renz</div>
                    <div class="small" style="color:rgba(245,237,224,.62);">Wedding session, 2025</div>
                </div>
            </div>
        </div>

        <div class="small" style="color:rgba(245,237,224,.62);">
            <i class="bi bi-geo-alt me-1"></i> {{ \App\Models\StudioSetting::get('studio_address') }}
        </div>
    </aside>

    <div class="auth-main">
        <div class="auth-card">
            <a href="{{ route('home') }}" class="auth-brand">
                <span class="brand-mark" style="width:36px;height:36px;border-radius:10px;background:#23211d;color:#f4e8d4;display:inline-grid;place-items:center;font-family:Georgia,serif;">L</span>
                Lumen Studio
            </a>

            @if (session('status'))
                <div class="alert alert-info mb-4">
                    <i class="bi bi-info-circle-fill"></i>
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if (session('success'))
                <div class="alert alert-success mb-4">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password') && ! $errors->has('password_confirmation') && ! $errors->has('current_password'))
                <div class="alert alert-danger mb-4">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

@include('layouts.partials.confirm-modal')
@stack('scripts')
</body>
</html>
