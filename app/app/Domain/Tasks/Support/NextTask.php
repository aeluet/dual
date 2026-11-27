<?php

namespace App\Domain\Tasks\Support;

use App\Domain\Tasks\Enums\TaskState;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\TaskStateResolver;
use Carbon\CarbonImmutable;

/**
 * Light view of the next pending task of a placement ("próxima tarea" column, E5 list).
 * Built either from a Task or from the next_task_* columns added by NextTaskResolver::addToQuery().
 */
final readonly class NextTask
{
    public function __construct(
        public int $id,
        public TaskType $type,
        public ?int $sequence,
        public CarbonImmutable $dueOn,
    ) {}

    public static function fromTask(Task $task): self
    {
        return new self($task->id, $task->type, $task->sequence, $task->due_on);
    }

    public function label(): string
    {
        return TaskLabel::for($this->type, $this->sequence);
    }

    public function state(): TaskState
    {
        return app(TaskStateResolver::class)->forDate($this->dueOn, false, CarbonImmutable::now());
    }
}
