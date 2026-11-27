<?php

namespace App\Domain\Tasks\Events;

use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskType;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Generic "the action of this task has been done" signal (RF-TAR-04) for epics that have no
 * dedicated event yet. Expected emitters:
 *   - E11 when the individual plan becomes active:      TaskActionCompleted::dispatch($placement, TaskType::Plan, null, $plan)
 *   - E13 when the final evaluation is closed:          TaskActionCompleted::dispatch($placement, TaskType::Evaluation, null, $evaluation)
 *   - E14 when the student PDF report is generated:     TaskActionCompleted::dispatch($placement, TaskType::Report, null, $report)
 */
final class TaskActionCompleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Placement $placement,
        public readonly TaskType $type,
        public readonly ?int $sequence = null,
        public readonly ?Model $source = null,
    ) {}
}
