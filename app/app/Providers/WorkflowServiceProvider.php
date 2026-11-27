<?php

namespace App\Providers;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Identity\Observers\StudentEmailObserver;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\Student;
use App\Domain\Tasks\Observers\FollowUpTaskObserver;
use App\Domain\Tasks\Observers\InstructorAssignmentObserver;
use App\Domain\Tasks\Observers\PlacementTasksObserver;
use Illuminate\Support\ServiceProvider;

/**
 * E7/E8 model observers, registered here so the shared models stay untouched:
 *  - Student email change → revoke the pending access link (RF-AUT-06)
 *  - Placement dates/tutor change → recalculate/reassign pending tasks (A-6)
 *  - Instructor assignment / follow-up status → domain events that close tasks (RF-TAR-04)
 * Domain event listeners are auto-discovered (bootstrap/app.php), not registered here.
 */
class WorkflowServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Student::observe(StudentEmailObserver::class);
        Placement::observe(PlacementTasksObserver::class);
        PlacementInstructor::observe(InstructorAssignmentObserver::class);
        FollowUp::observe(FollowUpTaskObserver::class);
    }
}
