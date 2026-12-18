<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify builds the passkey management routes' middleware itself, so `verified`
 * cannot be added through config. This closes that gap: unverified users may not
 * register or delete passkeys, even by calling the endpoints directly.
 */
class EnsureVerifiedForPasskeys
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user instanceof MustVerifyEmail
            && ! $user->hasVerifiedEmail()
            && $request->routeIs('passkey.registration-options', 'passkey.store', 'passkey.destroy')
        ) {
            abort(403, 'Verify your email address before managing passkeys.');
        }

        return $next($request);
    }
}
