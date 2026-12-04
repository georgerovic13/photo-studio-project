<header class="public-navbar sticky-top">
    <nav class="navbar navbar-expand-lg container-wide py-2">
        <a class="navbar-brand" href="{{ route('home') }}">
            <img class="brand-logo" src="{{ asset('lumen-studio-logo.webp') }}" alt="" aria-hidden="true">
            <span>
                Lumen Studio
                <span class="brand-sub">Photography &amp; Portraits</span>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-4"></i>
        </button>

        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('packages.*') ? 'active' : '' }}" href="{{ route('packages.index') }}">Packages</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}">Services</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a></li>
            </ul>

            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 pb-3 pb-lg-0">
                @auth
                    @if (auth()->user()->isClient())
                        <div class="dropdown">
                            <button
                                class="btn btn-ghost notification-bell"
                                type="button"
                                data-bs-toggle="dropdown"
                                data-bs-offset="0,8"
                                aria-expanded="false"
                                aria-label="Notifications{{ $clientUnreadCount > 0 ? ', '.$clientUnreadCount.' unread' : '' }}"
                            >
                                <i class="bi bi-bell" aria-hidden="true"></i>
                                @if ($clientUnreadCount > 0)
                                    <span class="notification-count" aria-hidden="true">{{ $clientUnreadCount > 99 ? '99+' : $clientUnreadCount }}</span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end shadow-sm notification-dropdown-menu">
                                <div class="notification-dropdown-heading">
                                    <span>Notifications</span>
                                    <span class="small text-muted-ink">{{ $clientUnreadCount }} unread</span>
                                </div>
                                <div class="notification-dropdown-body">
                                    @forelse ($clientRecentNotifications as $notification)
                                        <form method="POST" action="{{ route('client.alerts.open', $notification) }}">
                                            @csrf
                                            <button class="dropdown-item notification-dropdown-item {{ $notification->is_read ? '' : 'is-unread' }}" type="submit">
                                                <div class="d-flex align-items-start gap-2">
                                                    <div class="notification-item-icon {{ $notification->is_read ? 'text-muted' : 'text-primary' }}">
                                                        <i class="bi {{ $notification->type === 'session_reminder' ? 'bi-alarm' : 'bi-calendar2-check' }}"></i>
                                                    </div>
                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                                            <span class="fw-semibold text-truncate">{{ $notification->title ?: 'Booking approved' }}</span>
                                                            @unless ($notification->is_read)
                                                                <span class="notification-unread-dot" aria-label="Unread"></span>
                                                            @endunless
                                                        </div>
                                                        <span class="notification-dropdown-message">{{ $notification->message }}</span>
                                                        <span class="notification-dropdown-time">{{ $notification->created_at->diffForHumans() }}</span>
                                                    </div>
                                                </div>
                                            </button>
                                        </form>
                                    @empty
                                        <p class="notification-dropdown-empty text-center">No notifications yet.</p>
                                    @endforelse
                                </div>
                                <a class="dropdown-item notification-dropdown-footer" href="{{ route('client.alerts.index') }}">
                                    <span>Open notification center</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a class="btn btn-primary btn-sm d-none d-lg-inline-flex" href="{{ route('admin.dashboard') }}">
                            <i class="bi bi-grid-1x2"></i> Studio dashboard
                        </a>
                    @endif
                    <div class="dropdown">
                        <button class="btn btn-ghost d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar">{{ auth()->user()->initials }}</span>
                            <span class="d-none d-xl-inline small fw-semibold">{{ auth()->user()->first_name }}</span>
                            <i class="bi bi-chevron-down small"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-2 py-1">
                                <div class="small fw-semibold">{{ auth()->user()->name }}</div>
                                <div class="small text-muted-ink">{{ auth()->user()->email }}</div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            @if (auth()->user()->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-grid-1x2"></i> Studio dashboard</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.bookings.index') }}"><i class="bi bi-calendar2-week"></i> Bookings</a></li>
                                <li><a class="dropdown-item" href="{{ route('account.security') }}"><i class="bi bi-shield-lock"></i> Account security</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('client.dashboard') }}"><i class="bi bi-grid-1x2"></i> My dashboard</a></li>
                                <li><a class="dropdown-item" href="{{ route('client.bookings.index') }}"><i class="bi bi-calendar2-week"></i> My bookings</a></li>
                                <li><a class="dropdown-item" href="{{ route('client.profile.edit') }}"><i class="bi bi-person"></i> Profile</a></li>
                                <li><a class="dropdown-item" href="{{ route('account.security') }}"><i class="bi bi-shield-lock"></i> Account security</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right"></i> Sign out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Sign in</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}">
                        <i class="bi bi-calendar2-plus"></i> Book a session
                    </a>
                @endauth
            </div>
        </div>
    </nav>
</header>
