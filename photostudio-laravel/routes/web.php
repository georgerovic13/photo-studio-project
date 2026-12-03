<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Client;
use App\Http\Controllers\Public as PublicPages;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', PublicPages\HomeController::class)->name('home');
Route::get('/packages', [PublicPages\PackageCatalogController::class, 'index'])->name('packages.index');
Route::get('/packages/{package:slug}', [PublicPages\PackageCatalogController::class, 'show'])->name('packages.show');
Route::get('/services', PublicPages\ServiceCatalogController::class)->name('services.index');
Route::get('/about', PublicPages\AboutController::class)->name('about');
Route::get('/contact', [PublicPages\ContactController::class, 'index'])->name('contact');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [Auth\AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [Auth\RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [Auth\RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [Auth\PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [Auth\NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [Auth\NewPasswordController::class, 'store'])->name('password.store');
});

Route::post('/logout', [Auth\AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/availability', [Client\BookingController::class, 'availability'])
        ->middleware('throttle:booking-api')
        ->name('availability');

    /*
    | Client area
    */
    Route::prefix('client')->name('client.')->group(function () {
        Route::get('/dashboard', Client\DashboardController::class)->name('dashboard');

        Route::get('/bookings', [Client\BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [Client\BookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [Client\BookingController::class, 'store'])
            ->middleware('throttle:booking-api')
            ->name('bookings.store');
        Route::post('/bookings/quote', [Client\BookingController::class, 'quote'])
            ->middleware('throttle:booking-api')
            ->name('bookings.quote');
        Route::get('/bookings/{booking}', [Client\BookingController::class, 'show'])->name('bookings.show');
        Route::patch('/bookings/{booking}/cancel', [Client\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::patch('/bookings/{booking}/accept-quote', [Client\BookingController::class, 'acceptQuote'])->name('bookings.accept-quote');
        Route::patch('/bookings/{booking}/decline-quote', [Client\BookingController::class, 'declineQuote'])->name('bookings.decline-quote');

        Route::get('/payments', [Client\PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{booking}', [Client\PaymentController::class, 'show'])->name('payments.show');
        Route::get('/alerts', [Client\NotificationCenterController::class, 'index'])->name('alerts.index');
        Route::patch('/alerts/{notification}/read', [Client\NotificationCenterController::class, 'markRead'])->name('alerts.read');
        Route::post('/alerts/read-all', [Client\NotificationCenterController::class, 'markAllRead'])->name('alerts.read-all');
        Route::post('/alerts/{notification}/open', [Client\NotificationCenterController::class, 'open'])->name('alerts.open');
        Route::get('/profile', [Client\ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [Client\ProfileController::class, 'update'])->name('profile.update');
    });

    /*
    | Admin area
    */
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

        Route::resource('packages', Admin\PackageController::class)->except(['show', 'destroy']);
        Route::patch('/packages/{package}/toggle', [Admin\PackageController::class, 'toggle'])->name('packages.toggle');
        Route::patch('/packages/{package}/archive', [Admin\PackageController::class, 'archive'])->name('packages.archive');
        Route::patch('/packages/{package}/restore', [Admin\PackageController::class, 'restore'])->name('packages.restore');

        Route::resource('services', Admin\ServiceController::class)->except(['show']);
        Route::patch('/services/{service}/toggle', [Admin\ServiceController::class, 'toggle'])->name('services.toggle');

        Route::get('/clients', [Admin\ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/{client}', [Admin\ClientController::class, 'show'])->name('clients.show');

        Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
        Route::patch('/bookings/{booking}/approve', [Admin\BookingController::class, 'approve'])->name('bookings.approve');
        Route::patch('/bookings/{booking}/reject', [Admin\BookingController::class, 'reject'])->name('bookings.reject');
        Route::patch('/bookings/{booking}/reschedule', [Admin\BookingController::class, 'reschedule'])->name('bookings.reschedule');
        Route::patch('/bookings/{booking}/cancel', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::patch('/bookings/{booking}/complete', [Admin\BookingController::class, 'complete'])->name('bookings.complete');
        Route::patch('/bookings/{booking}/quote', [Admin\BookingController::class, 'quote'])->name('bookings.quote');

        Route::get('/calendar', [Admin\CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/events', [Admin\CalendarController::class, 'events'])->name('calendar.events');

        Route::resource('schedule-blocks', Admin\ScheduleBlockController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [Admin\PaymentController::class, 'store'])->name('payments.store');
        Route::patch('/payments/{payment}/confirm', [Admin\PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::patch('/payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');
        Route::patch('/payments/{payment}/refund', [Admin\PaymentController::class, 'refund'])->name('payments.refund');

        Route::get('/sms-logs', [Admin\SmsLogController::class, 'index'])->name('sms-logs.index');

        Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
});

/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
