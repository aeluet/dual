<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\Invitation;
use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;

/**
 * Refreshes the placements.invitation_status cache (A-1) of every placement of a student
 * from the live ResolveStudentAccess result. Used after sending, accepting, an email change
 * and by dual:expire-invitations.
 */
final class SyncStudentAccessStatus
{
    public function __construct(private readonly ResolveStudentAccess $resolve) {}

    /** @return int placements whose cached status changed */
    public function __invoke(Student $student): int
    {
        $student->loadMissing('user');
        $state = $this->resolve->forStudent($student);

        $latest = $student->user !== null
            ? Invitation::query()->where('user_id', $student->user->id)->latest('id')->first()
            : null;

        $changed = 0;
        foreach ($student->placements()->get() as $placement) {
            /** @var Placement $placement */
            $placement->invitation_status = $state->status;
            $placement->invitation_sent_at = $state->status === InvitationStatus::None ? null : $latest?->created_at;
            $placement->invitation_sent_by = $state->status === InvitationStatus::None ? null : $latest?->sent_by;

            if ($placement->isDirty()) {
                $placement->save();
                $changed++;
            }
        }

        return $changed;
    }
}
