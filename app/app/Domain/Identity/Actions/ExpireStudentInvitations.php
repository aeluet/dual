<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Models\Placement;
use App\Support\Logging\SecurityLog;

/**
 * dual:expire-invitations (spec §6.4): placements whose cached status is "sent" but have no usable
 * link any more (7 days passed) are moved to "expired" (Caducado, RF-AUT-05). The links themselves
 * already stop working at expires_at; this only refreshes the cache used by lists and filters.
 */
final class ExpireStudentInvitations
{
    public function __construct(private readonly SyncStudentAccessStatus $sync) {}

    /** @return int placements marked as expired */
    public function __invoke(): int
    {
        $placements = Placement::query()
            ->where('invitation_status', InvitationStatus::Sent->value)
            ->whereDoesntHave('invitations', fn ($q) => $q->pending())
            ->with('student')
            ->get();

        $count = 0;
        foreach ($placements->pluck('student')->filter()->unique('id') as $student) {
            $count += ($this->sync)($student);
        }

        if ($count > 0) {
            SecurityLog::event('invitations_expired', ['placements' => $count]);
        }

        return $count;
    }
}
