<?php

namespace App\Domain\Tasks\Actions;

use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * The tutor moves the date of a follow-up (RF-TAR-03). The task is then marked as moved by hand
 * (due_on_overridden) so rule recalculations never touch it again (A-6), and its reminder is re-armed.
 * Authorisation (PlacementPolicy::manageTutoring) is checked by the caller.
 */
final class RescheduleTask
{
    public function __invoke(Task $task, CarbonImmutable $dueOn, User $by): Task
    {
        if ($task->type !== TaskType::FollowUp) {
            throw new DomainException('Only follow-up dates can be moved.');
        }
        if ($task->status !== TaskStatus::Pending) {
            throw new DomainException('Only pending tasks can be moved.');
        }

        $task->due_on = $dueOn->startOfDay();
        $task->due_on_overridden = true;
        $task->reminder_sent_at = null;
        $task->save();

        activity('placements')
            ->performedOn($task->placement()->firstOrFail())
            ->causedBy($by)
            ->withProperties(['task_id' => $task->id, 'type' => $task->type->value, 'sequence' => $task->sequence, 'due_on' => $task->due_on->toDateString()])
            ->event('task_rescheduled')
            ->log('task_rescheduled');

        return $task;
    }
}
