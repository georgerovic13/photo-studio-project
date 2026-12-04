<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head-tags')
</head>
<body class="admin-body">

<div class="admin-shell">
    <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
        <div class="sidebar-head">
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}" id="adminSidebarLabel">
                <span class="d-flex align-items-center gap-2">
                    <img class="brand-logo" src="{{ asset('lumen-studio-logo.webp') }}" alt="" aria-hidden="true">
                    <span>
                        Lumen Studio
                        <span class="brand-sub">Studio manager</span>
                    </span>
                </span>
            </a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" aria-label="Close sidebar"></button>
        </div>

        <div class="sidebar-scroll">
            <div class="nav-section">Overview</div>
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('admin.calendar.*') ? 'active' : '' }}" href="{{ route('admin.calendar.index') }}">
                <i class="bi bi-calendar3"></i> Calendar
            </a>

            <div class="nav-section">Studio</div>
            <a class="nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}" href="{{ route('admin.bookings.index') }}">
                <i class="bi bi-journal-check"></i> Bookings
                @if (($adminPendingBookings ?? 0) > 0)
                    <span class="nav-badge">{{ $adminPendingBookings }}</span>
                @endif
            </a>
            <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">
                <i class="bi bi-credit-card"></i> Payments
            </a>
            <a class="nav-link {{ request()->routeIs('admin.clients.*') ? 'active' : '' }}" href="{{ route('admin.clients.index') }}">
                <i class="bi bi-people"></i> Clients
            </a>
            <a class="nav-link {{ request()->routeIs('admin.schedule-blocks.*') ? 'active' : '' }}" href="{{ route('admin.schedule-blocks.index') }}">
                <i class="bi bi-calendar-x"></i> Unavailable periods
            </a>

            <div class="nav-section">Catalog</div>
            <a class="nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}" href="{{ route('admin.packages.index') }}">
                <i class="bi bi-box2-heart"></i> Packages
            </a>
            <a class="nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}" href="{{ route('admin.services.index') }}">
                <i class="bi bi-stars"></i> Services
            </a>

            <div class="nav-section">System</div>
            <a class="nav-link {{ request()->routeIs('admin.sms-logs.*') ? 'active' : '' }}" href="{{ route('admin.sms-logs.index') }}">
                <i class="bi bi-chat-left-text"></i> SMS logs
            </a>
            <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">
                <i class="bi bi-sliders2"></i> Studio settings
            </a>
            <a class="nav-link {{ request()->routeIs('account.security') ? 'active' : '' }}" href="{{ route('account.security') }}">
                <i class="bi bi-shield-lock"></i> Account security
            </a>
        </div>

        <div class="sidebar-foot">
            @php($user = auth()->user())
            <div class="d-flex align-items-center gap-2">
                <a class="user-chip flex-grow-1" href="{{ route('admin.settings.edit') }}">
                    <span class="avatar">{{ $user->initials }}</span>
                    <span class="text-truncate">
                        <span class="user-name d-block text-truncate">{{ $user->name }}</span>
                        <span class="user-role">Administrator</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-icon btn-ghost" title="Sign out" data-bs-toggle="tooltip">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-icon btn-ghost d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar">
                <i class="bi bi-list fs-5"></i>
            </button>
            <span class="topbar-title d-none d-md-inline">@yield('topbar', 'Studio manager')</span>

            <form class="topbar-search d-none d-sm-block" method="GET" action="{{ route('admin.bookings.index') }}" role="search">
                <i class="bi bi-search"></i>
                <input class="form-control" type="search" name="q" value="{{ request()->routeIs('admin.bookings.*') ? request('q') : '' }}" placeholder="Search reference or client…" aria-label="Search bookings">
            </form>

            <div class="topbar-actions">
                <a class="btn btn-icon btn-ghost" href="{{ route('home') }}" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="View public site">
                    <i class="bi bi-box-arrow-up-right"></i>
                </a>
                <a class="btn btn-primary btn-sm ms-1" href="{{ route('admin.bookings.index', ['status' => 'pending']) }}">
                    <i class="bi bi-inbox"></i> Review queue
                </a>
            </div>
        </header>

        <div class="admin-content">
            @include('layouts.partials.flash')
            @yield('content')
        </div>
    </div>
</div>

@include('layouts.partials.confirm-modal')
@stack('scripts')
</body>
</html>
