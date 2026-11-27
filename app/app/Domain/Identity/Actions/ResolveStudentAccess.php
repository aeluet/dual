<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Support\StudentAccessState;
use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;

/**
 * Live student access status (RF-AUT-05), from the student's user and their latest invitation:
 *  - active user (or latest link used)   → Active
 *  - latest link pending                  → Sent (date)
 *  - latest link expired                  → Expired
 *  - no link, or latest revoked by an email change (RF-AUT-06) → None
 * placements.invitation_status is only a cache of this (A-1), kept by SyncStudentAccessStatus.
 */
final class ResolveStudentAccess
{
    public function __invoke(Placement $placement): StudentAccessState
    {
        $placement->loadMissing('student.user');

        return $this->forStudent($placement->student);
    }

    public function forStudent(?Student $student): StudentAccessState
    {
        $user = $student?->user;

        if ($user === null) {
            return new StudentAccessState(InvitationStatus::None);
        }

        /** @var Invitation|null $latest */
        $latest = Invitation::query()->where('user_id', $user->id)->latest('id')->first();

        if ($user->active || $latest?->isUsed()) {
            return new StudentAccessState(InvitationStatus::Active, $latest?->created_at);
        }

        if ($latest === null || $latest->isRevoked()) {
            return new StudentAccessState(InvitationStatus::None);
        }

        if ($latest->isExpired()) {
            return new StudentAccessState(InvitationStatus::Expired, $latest->created_at, $latest->expires_at);
        }

        return new StudentAccessState(InvitationStatus::Sent, $latest->created_at, $latest->expires_at);
    }
}
