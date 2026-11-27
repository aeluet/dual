<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\InvitationAccepted;
use App\Domain\Identity\Exceptions\InvalidInvitation;
use App\Domain\Identity\Models\Invitation;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Consumes an invitation (RF-AUT-04, SEC-08): checks token hash, not used/revoked/expired,
 * sets the password and activates the account. The signature is checked by the
 * `signed` middleware on the route. Listeners of InvitationAccepted can update
 * placement.invitation_status (E7).
 */
final class AcceptInvitation
{
    /**
     * @throws InvalidInvitation
     */
    public function ensureUsable(Invitation $invitation, string $plainToken): void
    {
        if (! $invitation->matchesToken($plainToken)) {
            throw new InvalidInvitation('token');
        }
        if ($invitation->isUsed()) {
            throw new InvalidInvitation('used');
        }
        if ($invitation->isRevoked()) {
            throw new InvalidInvitation('revoked');
        }
        if ($invitation->isExpired()) {
            throw new InvalidInvitation('expired');
        }
    }

    /**
     * @throws InvalidInvitation
     */
    public function __invoke(Invitation $invitation, string $plainToken, string $password): User
    {
        $user = DB::transaction(function () use ($invitation, $plainToken, $password): User {
            /** @var Invitation $locked */
            $locked = Invitation::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();
            $this->ensureUsable($locked, $plainToken);

            $now = CarbonImmutable::now();
            $locked->used_at = $now;
            $locked->save();

            /** @var User $user */
            $user = User::query()->whereKey($locked->user_id)->lockForUpdate()->firstOrFail();
            $user->password = $password;
            $user->active = true;
            $user->email_verified_at = now();
            $user->save();

            return $user;
        });

        SecurityLog::event('invitation_accepted', ['invitation_id' => $invitation->id, 'user_id' => $user->id]);

        InvitationAccepted::dispatch($invitation->refresh(), $user);

        return $user;
    }
}
