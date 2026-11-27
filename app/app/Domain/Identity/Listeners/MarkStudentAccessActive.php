<?php

namespace App\Domain\Identity\Listeners;

use App\Domain\Identity\Actions\SyncStudentAccessStatus;
use App\Domain\Identity\Events\InvitationAccepted;
use App\Domain\Placements\Models\Student;

/**
 * ADR-09: after a student activates the account, placements.invitation_status → active.
 * Staff invitations (no student linked) are ignored. Auto-discovered.
 */
final class MarkStudentAccessActive
{
    public function __construct(private readonly SyncStudentAccessStatus $sync) {}

    public function handle(InvitationAccepted $event): void
    {
        $student = Student::query()->where('user_id', $event->user->id)->first();

        if ($student !== null) {
            ($this->sync)($student);
        }
    }
}
