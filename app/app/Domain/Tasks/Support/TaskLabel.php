<?php

namespace App\Domain\Tasks\Support;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;

/** Human label of a task: "Seguimiento 2/3", "Evaluación final"… */
final class TaskLabel
{
    public static function for(TaskType $type, ?int $sequence = null): string
    {
        if ($type === TaskType::FollowUp && $sequence !== null) {
            return (string) __('tasks.labels.follow_up', [
                'n' => $sequence,
                'total' => (int) config('dual.tasks.follow_ups.count', FollowUp::COUNT),
            ]);
        }

        return $type->label();
    }

    public static function of(Task $task): string
    {
        return self::for($task->type, $task->sequence);
    }
}
