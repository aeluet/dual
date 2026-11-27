<?php

namespace App\Domain\Placements\Events;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A placement got a (new) current instructor (RF-INS-01/02). E8 completes the
 * "instructor" task from it (RF-TAR-04): listeners must be idempotent.
 */
final class InstructorAssigned implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Placement $placement,
        public readonly PlacementInstructor $assignment,
    ) {}
}
