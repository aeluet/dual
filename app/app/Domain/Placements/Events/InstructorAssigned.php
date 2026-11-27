<?php

namespace App\Domain\Placements\Events;

use App\Domain\Placements\Models\PlacementInstructor;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A company instructor has been assigned to a placement (RF-INS-*). Closes the "instructor" task.
 *
 * Emitted automatically by Tasks\Observers\InstructorAssignmentObserver whenever a current
 * placement_instructors row is created, so ChangeInstructor (E5) does not have to fire it.
 * Firing it again is harmless: listeners are idempotent.
 */
final class InstructorAssigned implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly PlacementInstructor $assignment) {}
}
