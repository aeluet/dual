<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-07: password reset links are limited to 3 per hour per email+IP and, whatever the
 * e-mail, to 20 per hour per IP (M1, ADR-0017: no mass probing of addresses).
 * Fortify registers the route itself, so the limit is applied here (web group).
 */
class ThrottlePasswordResetLinks
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs('password.email')) {
            return $next($request);
        }

        $limits = [
            'password-reset:'.Str::transliterate(Str::lower((string) $request->input('email'))).'|'.$request->ip() => (int) config('dual.security.rate_limits.password_reset_per_hour', 3),
            'password-reset-ip:'.$request->ip() => (int) config('dual.security.rate_limits.password_reset_per_ip_per_hour', 20),
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ])->status(429);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 3600);
        }

        return $next($request);
    }
}
