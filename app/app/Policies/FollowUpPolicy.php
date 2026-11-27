<?php

namespace App\Policies;

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * Follow-ups (spec §3): own tutor only. Admin does not see tutoring (C-10). Students never.
 */
class FollowUpPolicy
{
    public function viewAny(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    public function view(User $user, FollowUp $followUp): bool
    {
        return $this->ownPlacement($user, $followUp);
    }

    public function create(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    /** A closed follow-up must be reopened first (RF-SEG-05). */
    public function update(User $user, FollowUp $followUp): bool
    {
        return $followUp->status === FollowUpStatus::Open && $this->ownPlacement($user, $followUp);
    }

    public function close(User $user, FollowUp $followUp): bool
    {
        return $this->update($user, $followUp);
    }

    /** Only its tutor reopens it (RF-SEG-05). */
    public function reopen(User $user, FollowUp $followUp): bool
    {
        return $followUp->status === FollowUpStatus::Closed && $this->ownPlacement($user, $followUp);
    }

    public function delete(User $user, FollowUp $followUp): bool
    {
        return false;
    }

    private function ownPlacement(User $user, FollowUp $followUp): bool
    {
        return $followUp->placement()->firstOrFail()->isTutoredBy($user);
    }
}
