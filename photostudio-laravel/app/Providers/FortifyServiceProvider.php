<?php

namespace App\Providers;

use App\Http\Responses\AuthenticatedUserResponse;
use App\Http\Responses\LogoutResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->app->singleton(LoginResponseContract::class, AuthenticatedUserResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, AuthenticatedUserResponse::class);
        $this->app->singleton(PasskeyLoginResponseContract::class, AuthenticatedUserResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()
                ->where('email', $request->input('email'))
                ->first();

            if (
                ! $user ||
                ! $user->is_active ||
                ! Hash::check((string) $request->input('password'), $user->password)
            ) {
                return null;
            }

            return $user;
        });

        Fortify::loginView(fn (): View => view('auth.login'));
        Fortify::twoFactorChallengeView(fn (): View => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn (): View => view('auth.confirm-password'));

        Passkeys::authorizeLoginUsing(
            fn (Request $request, User $user, Passkey $passkey): bool => $request->user() === null &&
                $user->is_active &&
                (string) $passkey->user_id === (string) $user->getAuthIdentifier(),
        );

        RateLimiter::for('two-factor', function (Request $request): Limit {
            return Limit::perMinute(5)->by(
                $request->session()->get('login.id').'|'.$request->ip(),
            );
        });

        RateLimiter::for('passkeys', function (Request $request): Limit {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
