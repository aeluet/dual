<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Domain\Identity\Support\IssuedInvitation;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Generic invitation (A-1, ADR-09, RF-AUT-01/04, SEC-08). Reused by:
 *  - staff invites by the admin (E1, App\Livewire\Admin\Users\Index)
 *  - student access by the tutor (E7): pass the $placement and audience 'student'.
 *
 * Revokes previous pending invitations, stores only the token hash and sends a
 * temporary signed URL valid for config('dual.invitation_ttl_days') days.
 * The invitee must already exist (inactive, without password).
 */
final class InviteUser
{
    public function __construct(private readonly RevokeInvitations $revoke) {}

    /**
     * @throws TooManyInvitations when the sender exceeds 30 invitations/hour (SEC-07)
     */
    public function __invoke(User $invitee, User $sender, ?Placement $placement = null, string $audience = 'staff'): IssuedInvitation
    {
        $this->throttle($sender);

        $ttlDays = (int) config('dual.invitation_ttl_days', 7);
        $expiresAt = CarbonImmutable::now()->addDays($ttlDays);
        $plainToken = Str::random(64);

        $invitation = DB::transaction(function () use ($invitee, $sender, $placement, $expiresAt, $plainToken): Invitation {
            ($this->revoke)($invitee);

            return Invitation::query()->create([
                'user_id' => $invitee->id,
                'placement_id' => $placement?->id,
                'email' => $invitee->email,
                'token_hash' => Invitation::hashToken($plainToken),
                'expires_at' => $expiresAt,
                'sent_by' => $sender->id,
            ]);
        });

        $url = URL::temporarySignedRoute('invitations.show', $expiresAt, [
            'invitation' => $invitation->id,
            'token' => $plainToken,
        ]);

        Notification::route('mail', $invitee->email)
            ->notify(new InvitationNotification($url, $ttlDays, $audience, $invitee->locale));

        SecurityLog::event('invitation_sent', [
            'invitation_id' => $invitation->id,
            'invitee_id' => $invitee->id,
            'placement_id' => $placement?->id,
            'audience' => $audience,
        ]);

        return new IssuedInvitation($invitation, $url);
    }

    private function throttle(User $sender): void
    {
        $key = 'invitations:'.$sender->id;
        $max = (int) config('dual.security.rate_limits.invitations_per_hour', 30);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw new TooManyInvitations(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 3600);
    }
}
