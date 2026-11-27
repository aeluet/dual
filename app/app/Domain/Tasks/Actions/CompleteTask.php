<?php

namespace App\Domain\Tasks\Actions;

use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Marks the pending task(s) of a placement as done because their action happened (RF-TAR-04).
 * Tasks are never closed by hand. Idempotent: an already done task is left as it is.
 */
final class CompleteTask
{
    /** @return int number of tasks closed */
    public function __invoke(Placement|int $placement, TaskType $type, ?int $sequence = null, ?Model $source = null): int
    {
        $query = Task::query()
            ->where('placement_id', $placement instanceof Placement ? $placement->id : $placement)
            ->where('type', $type->value)
            ->pending();

        if ($sequence !== null) {
            $query->where('sequence', $sequence);
        }

        $closed = 0;
        foreach ($query->get() as $task) {
            $task->status = TaskStatus::Done;
            $task->done_at = CarbonImmutable::now();
            if ($source !== null) {
                $task->source()->associate($source);
            }
            $task->save();
            $closed++;
        }

        return $closed;
    }

    /** Back to pending (e.g. a follow-up reopened by its tutor, RF-SEG-05). */
    public function reopen(Placement|int $placement, TaskType $type, ?int $sequence = null): int
    {
        $query = Task::query()
            ->where('placement_id', $placement instanceof Placement ? $placement->id : $placement)
            ->where('type', $type->value)
            ->where('status', TaskStatus::Done->value);

        if ($sequence !== null) {
            $query->where('sequence', $sequence);
        }

        return $query->update([
            'status' => TaskStatus::Pending->value,
            'done_at' => null,
            'source_type' => null,
            'source_id' => null,
            'updated_at' => CarbonImmutable::now(),
        ]);
    }
}
