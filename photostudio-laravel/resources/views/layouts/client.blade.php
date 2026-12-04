<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head-tags')
</head>
<body class="client-body">

@include('layouts.partials.public-nav')

<div class="client-subnav">
    <div class="container-wide">
        <a class="{{ request()->routeIs('client.dashboard') ? 'active' : '' }}" href="{{ route('client.dashboard') }}">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
        <a class="{{ request()->routeIs('client.bookings.*') ? 'active' : '' }}" href="{{ route('client.bookings.index') }}">
            <i class="bi bi-calendar2-week"></i> My bookings
        </a>
        <a class="{{ request()->routeIs('client.payments.*') ? 'active' : '' }}" href="{{ route('client.payments.index') }}">
            <i class="bi bi-credit-card"></i> Payments
        </a>
        <a class="{{ request()->routeIs('client.profile.*') ? 'active' : '' }}" href="{{ route('client.profile.edit') }}">
            <i class="bi bi-person"></i> Profile
        </a>
        <a class="{{ request()->routeIs('account.security') ? 'active' : '' }}" href="{{ route('account.security') }}">
            <i class="bi bi-shield-lock"></i> Security
        </a>
    </div>
</div>

<main class="client-content">
    @include('layouts.partials.flash')
    @yield('content')
</main>

<footer class="border-top py-3" style="background:#fffdfa;">
    <div class="container-wide d-flex flex-wrap justify-content-between gap-2 small text-muted-ink">
        <span>&copy; {{ now()->year }} {{ \App\Models\StudioSetting::get('studio_name') }}</span>
        <span>
            Need help? <a href="{{ route('contact') }}" class="link-secondary">Message the studio</a>
        </span>
    </div>
</footer>

@include('layouts.partials.confirm-modal')
@stack('scripts')
</body>
</html>
