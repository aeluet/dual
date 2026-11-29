<?php

namespace App\Domain\Tasks\Actions;

use App\Domain\Documents\Support\RequiredDocuments;
use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\TaskRules;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creates the missing tasks of a complete placement and recalculates the pending ones
 * (RF-TAR-01/02/03, A-3, A-6, A-10). Idempotent: safe to run any number of times.
 *
 *  - one task per TaskRules blueprint (type + sequence); never duplicated;
 *  - pending tasks that were not moved by hand (due_on_overridden = false) follow the rules,
 *    so a change of starts_on/ends_on moves them; done/cancelled/overridden ones are untouched;
 *  - pending tasks are assigned to the current tutor;
 *  - the 3 follow_ups rows are created and linked to their task (the date lives on the task, A-10);
 *  - tasks whose action is already done (instructor assigned, documents uploaded, access sent,
 *    follow-up closed, plan active) are closed straight away.
 */
final class SyncPlacementTasks
{
    public function __construct(
        private readonly TaskRules $rules,
        private readonly RequiredDocuments $requiredDocuments,
        private readonly CompleteTask $completeTask,
    ) {}

    /** @return int number of tasks created */
    public function __invoke(Placement $placement): int
    {
        if ($placement->completed_at === null
            || $placement->starts_on === null
            || $placement->ends_on === null
            || $placement->status === PlacementStatus::Withdrawn) {
            return 0;
        }

        $created = DB::transaction(function () use ($placement): int {
            // Serialise concurrent runs for the same placement (double event, queue retries).
            Placement::query()->whereKey($placement->id)->lockForUpdate()->value('id');

            $existing = Task::query()->where('placement_id', $placement->id)->get()
                ->keyBy(fn (Task $task): string => $task->type->value.'#'.($task->sequence ?? 0));

            $created = 0;
            foreach ($this->rules->blueprints($placement->starts_on, $placement->ends_on) as $blueprint) {
                /** @var Task|null $task */
                $task = $existing->get($blueprint->key());

                if ($task === null) {
                    $task = new Task([
                        'placement_id' => $placement->id,
                        'type' => $blueprint->type,
                        'sequence' => $blueprint->sequence,
                        'due_on' => $blueprint->dueOn,
                        'due_on_overridden' => false,
                        'assignee_id' => $placement->tutor_id,
                    ]);
                    $task->save();
                    $created++;
                } elseif ($task->status === TaskStatus::Pending) {
                    if (! $task->due_on_overridden && ! $task->due_on->isSameDay($blueprint->dueOn)) {
                        $task->due_on = $blueprint->dueOn;
                        $task->reminder_sent_at = null; // new date, new reminder (RF-TAR-06)
                    }
                    $task->assignee_id = $placement->tutor_id;
                    $task->save();
                }

                if ($blueprint->type === TaskType::FollowUp && $blueprint->sequence !== null) {
                    $this->linkFollowUp($placement, $task, $blueprint->sequence);
                }
            }

            return $created;
        });

        $this->closeSatisfied($placement);

        return $created;
    }

    private function linkFollowUp(Placement $placement, Task $task, int $sequence): void
    {
        $followUp = FollowUp::query()->firstOrCreate(
            ['placement_id' => $placement->id, 'sequence' => $sequence],
            ['task_id' => $task->id],
        );

        if ($followUp->task_id === null) {
            $followUp->task_id = $task->id;
            $followUp->save();
        }
    }

    /** Close the tasks whose action happened before the tasks existed (RF-TAR-04). */
    private function closeSatisfied(Placement $placement): void
    {
        $hasInstructor = PlacementInstructor::query()
            ->where('placement_id', $placement->id)
            ->whereNull('to_date')
            ->exists();
        if ($hasInstructor) {
            ($this->completeTask)($placement, TaskType::Instructor);
        }

        if ($this->requiredDocuments->missing($placement) === []) {
            ($this->completeTask)($placement, TaskType::Documents);
        }

        if ($placement->invitation_status !== InvitationStatus::None) {
            ($this->completeTask)($placement, TaskType::SendAccess);
        }

        // E11: the plan task of a placement whose plan was activated before the task existed (A-3).
        $activePlan = IndividualPlan::query()
            ->where('placement_id', $placement->id)
            ->where('status', PlanStatus::Active->value)
            ->first();
        if ($activePlan !== null) {
            ($this->completeTask)($placement, TaskType::Plan, null, $activePlan);
        }

        FollowUp::query()
            ->where('placement_id', $placement->id)
            ->where('status', FollowUpStatus::Closed->value)
            ->get()
            ->each(fn (FollowUp $followUp) => ($this->completeTask)($placement, TaskType::FollowUp, $followUp->sequence, $followUp));
    }

    /** Re-assign the pending tasks after a tutor change (ADR-08). */
    public function reassign(Placement $placement): int
    {
        return Task::query()
            ->where('placement_id', $placement->id)
            ->pending()
            ->update(['assignee_id' => $placement->tutor_id, 'updated_at' => CarbonImmutable::now()]);
    }
}
