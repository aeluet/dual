<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Catalog\Models\Module;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanModule;
use Illuminate\Support\Facades\DB;

/**
 * Step 1 of the plan (RF-PLA-01): the modules of the student's cycle that enter the DUAL.
 *
 *  - only modules of the placement's cycle; an inactive module is accepted only if it was
 *    already in the plan (RF-CAT-02: deactivated, never deleted);
 *  - name and number are copied (snapshot, RF-CAT-05) when the module joins the plan;
 *  - a module whose IE already have degrees in a follow-up cannot leave the plan.
 */
final class SyncPlanModules
{
    /** @param list<int> $moduleIds */
    public function __invoke(IndividualPlan $plan, array $moduleIds): void
    {
        $moduleIds = array_values(array_unique(array_map('intval', $moduleIds)));
        $cycleId = $plan->placement()->value('cycle_id');

        DB::transaction(function () use ($plan, $moduleIds, $cycleId): void {
            $current = PlanModule::query()->where('plan_id', $plan->id)->get()->keyBy('module_id');

            $modules = Module::query()->whereIn('id', $moduleIds)->where('cycle_id', $cycleId)->get()->keyBy('id');
            foreach ($moduleIds as $id) {
                $module = $modules->get($id);
                if ($module === null || (! $module->active && ! $current->has($id))) {
                    throw PlanChangeRejected::invalidSelection();
                }
            }

            foreach ($current as $moduleId => $planModule) {
                if (in_array((int) $moduleId, $moduleIds, true)) {
                    continue;
                }
                $graded = FollowUpOutcome::query()
                    ->whereIn('plan_outcome_id', $planModule->outcomes()->select('id'))
                    ->exists();
                if ($graded) {
                    throw PlanChangeRejected::hasDegrees($planModule->module_number_snapshot.' '.$planModule->module_name_snapshot);
                }
                $planModule->delete();
            }

            foreach ($modules->sortBy('number') as $module) {
                PlanModule::query()->firstOrCreate(
                    ['plan_id' => $plan->id, 'module_id' => $module->id],
                    ['module_number_snapshot' => $module->number, 'module_name_snapshot' => $module->name, 'position' => $module->number],
                );
            }
        });
    }
}
