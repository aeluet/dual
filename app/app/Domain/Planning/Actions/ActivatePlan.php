<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * draft → active (E11). The plan must be complete: at least one module, every module with
 * at least one IE and every IE with at least one activity (RF-PLA-01/02).
 *
 * Activating completes the plan task (TaskActionCompleted, RF-TAR-04) and re-derives the
 * placement status (plan_pendiente → en_curso, ComputeStatus). From then on the plan IE
 * appear in the follow-ups (RF-PLA-03) and the student sees the plan (RF-PLA-07).
 * Idempotent. Authorisation (IndividualPlanPolicy::activate) is the caller's job.
 */
final class ActivatePlan
{
    public function __invoke(IndividualPlan $plan, User $by): IndividualPlan
    {
        if ($plan->isActive()) {
            return $plan;
        }

        $problems = $this->problems($plan);
        if ($problems !== []) {
            throw new PlanChangeRejected($problems[0]['reason'], $problems[0]['params']);
        }

        return DB::transaction(function () use ($plan, $by): IndividualPlan {
            $plan->status = PlanStatus::Active;
            $plan->activated_at = CarbonImmutable::now();
            $plan->save();

            activity('placements')
                ->performedOn($plan)
                ->causedBy($by)
                ->withProperties(['placement_id' => $plan->placement_id])
                ->event('plan_activated')
                ->log('plan_activated');

            $placement = $plan->placement()->firstOrFail();
            $placement->save(); // PlacementObserver re-derives the status with the active plan

            TaskActionCompleted::dispatch($placement, TaskType::Plan, null, $plan);

            return $plan;
        });
    }

    /**
     * What is still missing before the plan can be activated, as lang keys under plan.errors.
     *
     * @return list<array{reason: string, params: array<string, string|int>}>
     */
    public function problems(IndividualPlan $plan): array
    {
        $plan->load(['modules.outcomes' => fn ($q) => $q->withCount('activities')]);

        if ($plan->modules->isEmpty()) {
            return [['reason' => 'no_modules', 'params' => []]];
        }

        $problems = [];
        foreach ($plan->modules as $module) {
            if ($module->outcomes->isEmpty()) {
                $problems[] = ['reason' => 'module_without_outcomes', 'params' => ['module' => $module->module_number_snapshot.' '.$module->module_name_snapshot]];

                continue;
            }
            foreach ($module->outcomes as $outcome) {
                if ((int) $outcome->getAttribute('activities_count') === 0) {
                    $problems[] = ['reason' => 'outcome_without_activities', 'params' => ['outcome' => $module->module_number_snapshot.'.'.$outcome->number_snapshot]];
                }
            }
        }

        return $problems;
    }
}
