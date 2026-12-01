@extends('layouts.client')

@section('title', 'Notifications · Lumen Studio')

@section('content')
    <div class="container-wide">
        <div class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="eyebrow mb-2">Booking updates</div>
                <h1>Notifications</h1>
                <p>Booking decisions, schedule changes, and reminders from the studio.</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('client.alerts.read-all') }}">
                    @csrf
                    <button class="btn btn-outline-dark btn-sm" type="submit">
                        <i class="bi bi-check2-all me-1"></i> Mark all as read
                    </button>
                </form>
            @endif
        </div>

        <div class="surface notification-center">
            <div class="surface-header">
                <h2>Studio alerts</h2>
                <span class="small text-muted-ink">{{ $notifications->total() }} notification{{ $notifications->total() === 1 ? '' : 's' }}</span>
            </div>

            @if ($notifications->isEmpty())
                <x-empty-state icon="bell" title="No notifications yet">
                    Important updates about your bookings will appear here.
                </x-empty-state>
            @else
                <div class="notification-list">
                    @foreach ($notifications as $notification)
                        <article class="notification-card {{ $notification->is_read ? '' : 'is-unread' }}">
                            <div class="notification-card-icon" aria-hidden="true">
                                <i class="bi {{ $notification->type === 'session_reminder' ? 'bi-alarm' : 'bi-calendar2-check' }}"></i>
                            </div>
                            <div class="notification-card-content">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <h3>{{ $notification->title }}</h3>
                                    <time class="notification-card-time" datetime="{{ $notification->created_at->toIso8601String() }}">
                                        {{ $notification->created_at->format('M j, Y · g:i A') }}
                                    </time>
                                </div>
                                <p>{{ $notification->message }}</p>
                                @if ($notification->booking)
                                    <span class="badge badge-soft">Booking {{ $notification->booking->booking_reference }}</span>
                                @endif
                                <div class="notification-card-actions">
                                    @if ($notification->booking)
                                        <form method="POST" action="{{ route('client.alerts.open', $notification) }}">
                                            @csrf
                                            <button class="btn btn-primary btn-sm" type="submit">View booking</button>
                                        </form>
                                    @endif
                                    @unless ($notification->is_read)
                                        <form method="POST" action="{{ route('client.alerts.read', $notification) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-outline-dark btn-sm" type="submit">Mark as read</button>
                                        </form>
                                    @endunless
                                </div>
                            </div>
                            @unless ($notification->is_read)
                                <span class="notification-unread-dot" aria-label="Unread"></span>
                            @endunless
                        </article>
                    @endforeach
                </div>
                <div class="p-3 border-top">
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
