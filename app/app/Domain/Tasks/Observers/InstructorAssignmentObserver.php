<?php

namespace App\Domain\Tasks\Observers;

use App\Domain\Placements\Events\InstructorAssigned;
use App\Domain\Placements\Models\PlacementInstructor;

/**
 * Emits InstructorAssigned whenever a current instructor assignment is stored, whoever stores it
 * (ChangeInstructor in E5, an import, a seeder). Registered by WorkflowServiceProvider.
 */
final class InstructorAssignmentObserver
{
    public function created(PlacementInstructor $assignment): void
    {
        if ($assignment->to_date === null) {
            InstructorAssigned::dispatch($assignment);
        }
    }
}
