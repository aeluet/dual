<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Invitation;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Invalidates every pending invitation of a user (resend, email change: RF-AUT-05/06, SEC-08).
 */
final class RevokeInvitations
{
    /** @return int number of revoked invitations */
    public function __invoke(User $user): int
    {
        return Invitation::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => CarbonImmutable::now()]);
    }
}
