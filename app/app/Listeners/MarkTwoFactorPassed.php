<?php

namespace App\Listeners;

use App\Http\Middleware\EnsureTwoFactorForAdmins;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

/**
 * A2 (ADR-0017): records in the session that THIS session proved the TOTP (login challenge
 * or confirming the set-up), so EnsureTwoFactorForAdmins can tell it apart from a session
 * that was authenticated in any other way.
 */
class MarkTwoFactorPassed
{
    public function handle(ValidTwoFactorAuthenticationCodeProvided|TwoFactorAuthenticationConfirmed $event): void
    {
        if (app()->bound('session.store') && app('session.store')->isStarted()) {
            session()->put(EnsureTwoFactorForAdmins::SESSION_KEY, $event->user->getAuthIdentifier());
        }
    }
}
