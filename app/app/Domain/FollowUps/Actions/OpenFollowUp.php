<?php

namespace App\Domain\FollowUps\Actions;

use App\Domain\FollowUps\Exceptions\InvalidFollowUpSequence;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;

/**
 * A-10: returns follow-up n/3 of a placement, creating it when the form is opened if the
 * task generator has not done it yet (e.g. the placement is not complete). It points to its
 * task when the task exists. Never more than 3 (RF-SEG-01): sequence 1..3 + UNIQUE.
 * Authorisation (FollowUpPolicy::create) is checked by the caller.
 */
final class OpenFollowUp
{
    public function __invoke(Placement $placement, int $sequence): FollowUp
    {
        if ($sequence < 1 || $sequence > FollowUp::COUNT) {
            throw InvalidFollowUpSequence::make($sequence);
        }

        $followUp = FollowUp::query()->firstOrCreate(['placement_id' => $placement->id, 'sequence' => $sequence]);

        if ($followUp->task_id === null) {
            $taskId = Task::query()->where('placement_id', $placement->id)
                ->where('type', TaskType::FollowUp->value)->where('sequence', $sequence)->value('id');
            if ($taskId !== null) {
                $followUp->task_id = (int) $taskId;
                $followUp->save();
            }
        }

        return $followUp;
    }
}
