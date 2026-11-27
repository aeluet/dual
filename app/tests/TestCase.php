<?php

namespace Tests;

use App\Http\Middleware\EnsureTwoFactorForAdmins;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Acting as a user with confirmed 2FA = a session that already passed the TOTP challenge
     * (ADR-0017). Use $this->be($user) to get a session WITHOUT that mark.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if ($user instanceof User && $user->hasConfirmedTwoFactor()) {
            $this->withSession([EnsureTwoFactorForAdmins::SESSION_KEY => $user->getAuthIdentifier()]);
        }

        return $this;
    }
}
