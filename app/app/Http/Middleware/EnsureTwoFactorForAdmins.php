<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-09: admins must have confirmed TOTP 2FA before using the app.
 * The requirement can only be switched off in the local environment
 * (DUAL_ADMIN_2FA_REQUIRED=false), never in staging or production.
 *
 * A2 (ADR-0017): a user with confirmed 2FA must also have passed the challenge IN THIS
 * SESSION (marked by App\Listeners\MarkTwoFactorPassed). Otherwise the session is logged
 * out and sent to the TOTP challenge.
 */
class EnsureTwoFactorForAdmins
{
    public const SESSION_KEY = 'auth.two_factor_passed';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && self::mustPassChallenge($request, $user)) {
            return self::sendToChallenge($request, $user);
        }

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

    public static function mustPassChallenge(Request $request, User $user): bool
    {
        return $user->hasConfirmedTwoFactor()
            && $request->hasSession()
            && $request->session()->get(self::SESSION_KEY) !== $user->getAuthIdentifier();
    }

    public static function sendToChallenge(Request $request, User $user): Response
    {
        Auth::guard('web')->logout();
        $request->session()->put(['login.id' => $user->getAuthIdentifier(), 'login.remember' => false]);

        if ($request->expectsJson()) {
            abort(403, __('auth.two_factor.required'));
        }

        return redirect()->route('two-factor.login');
    }
}
