<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use Illuminate\Support\Facades\DB;

/**
 * Step 2 of the plan (RF-PLA-01): the IE of every plan module.
 *
 *  - $selection = [plan_module_id => list<learning_outcome_id>]; plan modules left out keep
 *    no IE; only IE of that module, active or already in the plan;
 *  - number and text are copied (snapshot, RF-CAT-05) when the IE joins the plan;
 *  - an IE that already has degrees in a follow-up cannot leave the plan (its activities
 *    and degrees would go with it).
 */
final class SyncPlanOutcomes
{
    /** @param array<int|string, list<int|string>> $selection */
    public function __invoke(IndividualPlan $plan, array $selection): void
    {
        DB::transaction(function () use ($plan, $selection): void {
            foreach (PlanModule::query()->where('plan_id', $plan->id)->get() as $planModule) {
                $wanted = array_values(array_unique(array_map('intval', $selection[$planModule->id] ?? [])));
                $this->syncModule($planModule, $wanted);
            }

            $unknown = array_diff(array_map('intval', array_keys($selection)), PlanModule::query()->where('plan_id', $plan->id)->pluck('id')->all());
            if ($unknown !== []) {
                throw PlanChangeRejected::invalidSelection();
            }
        });
    }

    /** @param list<int> $wanted */
    private function syncModule(PlanModule $planModule, array $wanted): void
    {
        $current = PlanOutcome::query()->where('plan_module_id', $planModule->id)->get()->keyBy('learning_outcome_id');

        $outcomes = $planModule->module_id === null
            ? collect()
            : LearningOutcome::query()->whereIn('id', $wanted)->where('module_id', $planModule->module_id)->get()->keyBy('id');
        foreach ($wanted as $id) {
            $outcome = $outcomes->get($id);
            if ($outcome === null || (! $outcome->active && ! $current->has($id))) {
                throw PlanChangeRejected::invalidSelection();
            }
        }

        foreach ($current as $outcomeId => $planOutcome) {
            if (in_array((int) $outcomeId, $wanted, true)) {
                continue;
            }
            if (FollowUpOutcome::query()->where('plan_outcome_id', $planOutcome->id)->exists()) {
                throw PlanChangeRejected::hasDegrees($planModule->module_number_snapshot.'.'.$planOutcome->number_snapshot);
            }
            $planOutcome->delete();
        }

        foreach ($outcomes->sortBy('number') as $outcome) {
            PlanOutcome::query()->firstOrCreate(
                ['plan_module_id' => $planModule->id, 'learning_outcome_id' => $outcome->id],
                ['number_snapshot' => $outcome->number, 'text_snapshot' => $outcome->text_eu, 'position' => $outcome->number],
            );
        }
    }
}
