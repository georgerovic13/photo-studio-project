<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\ClientNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip())
                ->response(fn () => back()->withErrors([
                    'email' => 'Too many login attempts. Please wait a minute and try again.',
                ])->withInput($request->only('email')));
        });

        RateLimiter::for('booking-api', function (Request $request) {
            return Limit::perMinute(40)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('layouts.admin', function ($view) {
            $user = auth()->user();

            $view->with([
                'adminPendingBookings' => $user?->isAdmin() ? Booking::query()->where('status', 'pending')->count() : 0,
            ]);
        });

        View::composer('layouts.partials.public-nav', function ($view) {
            $user = auth()->user();

            $view->with([
                'clientUnreadCount' => $user?->isClient()
                    ? $user->clientNotifications()->where('is_read', false)->count()
                    : 0,
                'clientRecentNotifications' => $user?->isClient()
                    ? ClientNotification::query()->where('client_id', $user->id)->latest()->limit(5)->get()
                    : collect(),
            ]);
        });
    }
}
