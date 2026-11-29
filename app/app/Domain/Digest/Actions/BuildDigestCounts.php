<?php

namespace App\Domain\Digest\Actions;

use App\Domain\Digest\Support\DigestCounts;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * E16 · RF-TAR-07: counts of the weekly digest of one tutor on $today (see DigestCounts).
 * Same scope as the task reminders (RF-TAR-06): pending tasks assigned to the user, of placements
 * that are not withdrawn or closed. "This week" = today … Sunday.
 */
final class BuildDigestCounts
{
    public function __invoke(User $user, CarbonImmutable $today): DigestCounts
    {
        $today = $today->startOfDay();
        $endOfWeek = $today->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();
        $followUpUntil = $today->addDays((int) config('dual.digest.follow_up_days', 14));
        $evaluationUntil = $today->addDays((int) config('dual.digest.evaluation_days', 14));

        $tasks = Task::query()
            ->pending()
            ->where('assignee_id', $user->id)
            ->whereHas('placement', fn ($q) => $q->whereNotIn('status', [PlacementStatus::Withdrawn->value, PlacementStatus::Closed->value]))
            ->get(['id', 'type', 'due_on']);

        $counts = array_fill_keys(['tasks_overdue', 'tasks_this_week', 'follow_ups_overdue', 'follow_ups_upcoming', 'evaluations_pending'], 0);

        foreach ($tasks as $task) {
            $due = $task->due_on->startOfDay();
            $overdue = $due->lessThan($today);

            match ($task->type) {
                TaskType::FollowUp => match (true) {
                    $overdue => $counts['follow_ups_overdue']++,
                    $due->lessThanOrEqualTo($followUpUntil) => $counts['follow_ups_upcoming']++,
                    default => null,
                },
                TaskType::Evaluation => $due->lessThanOrEqualTo($evaluationUntil) ? $counts['evaluations_pending']++ : null,
                default => match (true) {
                    $overdue => $counts['tasks_overdue']++,
                    $due->lessThanOrEqualTo($endOfWeek) => $counts['tasks_this_week']++,
                    default => null,
                },
            };
        }

        return DigestCounts::fromArray($counts);
    }
}
