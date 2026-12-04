<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatedUserResponse implements LoginResponse, PasskeyLoginResponse, TwoFactorLoginResponse
{
    public function toResponse($request): Response
    {
        if (! $request instanceof Request) {
            throw new \InvalidArgumentException('An HTTP request is required.');
        }

        $user = $request->user();

        if (! $user instanceof User || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been deactivated. Please contact the studio.',
            ]);
        }

        $destination = $user->isAdmin()
            ? route('admin.dashboard')
            : route('client.dashboard');

        $redirect = redirect()->intended($destination);

        if ($request->wantsJson()) {
            return new JsonResponse([
                'two_factor' => false,
                'redirect' => $redirect->getTargetUrl(),
            ]);
        }

        return $redirect;
    }
}
