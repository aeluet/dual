<?php

namespace App\Support\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * B1 (ADR-0017): after a password change or reset, every other session of the user stored
 * in the database is deleted, so a stolen session cannot outlive the new password.
 * AuthenticateSession (web group) covers the other session drivers on the next request.
 */
final class EndOtherSessions
{
    public function __invoke(User $user, ?string $keepSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->when($keepSessionId !== null, fn ($q) => $q->where('id', '!=', $keepSessionId))
            ->delete();
    }
}
