<?php

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Invitation;
use App\Domain\Placements\Models\Placement;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * The tutor has sent (or re-sent) the access link to the student (RF-AUT-02).
 * Emitted by Identity\Actions\SendStudentAccess. Closes the "send_access" reminder.
 */
final class StudentAccessSent implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Placement $placement,
        public readonly Invitation $invitation,
    ) {}
}
