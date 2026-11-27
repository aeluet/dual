<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-09: admins must have confirmed TOTP 2FA before using the app.
 * The requirement can only be switched off in the local environment
 * (DUAL_ADMIN_2FA_REQUIRED=false), never in staging or production.
 */
class EnsureTwoFactorForAdmins
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && self::mustSetUp($user)) {
            if ($request->expectsJson()) {
                abort(403, __('auth.two_factor.required'));
            }

            return redirect()->route('two-factor.setup')->with('status', __('auth.two_factor.required'));
        }

        return $next($request);
    }

    public static function required(): bool
    {
        return config('dual.security.admin_two_factor_required', true) || ! app()->isLocal();
    }

    public static function mustSetUp(User $user): bool
    {
        return self::required() && $user->isAdmin() && ! $user->hasConfirmedTwoFactor();
    }
}
