<?php

namespace App\Domain\Tasks;

use App\Domain\Tasks\Enums\TaskState;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * RF-TAR-05: Vencida · Vence en ≤ 2 días · Esta semana · Con margen · Hecha.
 *
 *  - Overdue:    due date before today
 *  - DueSoon:    today … today + soonDays (config dual.reminder_days_before, default 2)
 *  - ThisWeek:   later, but within the current calendar week (Monday–Sunday)
 *  - WithMargin: anything later
 *  - Done:       the task is no longer pending (done or cancelled)
 */
final class TaskStateResolver
{
    private readonly int $soonDays;

    public function __construct(?int $soonDays = null)
    {
        $this->soonDays = $soonDays ?? (int) config('dual.reminder_days_before', 2);
    }

    public function resolve(Task $task, ?CarbonInterface $today = null): TaskState
    {
        return $this->forDate(
            $task->due_on,
            $task->status !== TaskStatus::Pending,
            CarbonImmutable::instance($today ?? CarbonImmutable::now()),
        );
    }

    public function forDate(?CarbonInterface $dueOn, bool $done, CarbonInterface $today): TaskState
    {
        if ($done) {
            return TaskState::Done;
        }

        if ($dueOn === null) {
            return TaskState::WithMargin;
        }

        $today = CarbonImmutable::instance($today)->startOfDay();
        $due = CarbonImmutable::instance($dueOn)->startOfDay();

        if ($due->lessThan($today)) {
            return TaskState::Overdue;
        }

        if ($due->lessThanOrEqualTo($today->addDays($this->soonDays))) {
            return TaskState::DueSoon;
        }

        if ($due->lessThanOrEqualTo($today->endOfWeek(CarbonInterface::SUNDAY)->startOfDay())) {
            return TaskState::ThisWeek;
        }

        return TaskState::WithMargin;
    }
}
