<?php

namespace App\Domain\Evaluation\Actions;

use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Planning\Models\IndividualPlan;

/**
 * Keeps the grade rows of an open evaluation in line with the ACTIVE plan (RF-EVA-02, RF-PLA-03)
 * and the 5 competencies (RF-EVA-03):
 *  - one module row per plan module, with number and name copied as snapshots (spec §5.2);
 *  - rows of modules that left the plan are removed (the plan editor refuses to remove a module
 *    that already has an evaluation grade, see SyncPlanModules);
 *  - one competency row per active competency.
 * Never touches a closed evaluation (its rows are frozen by FrozenWhenEvaluationClosed).
 */
final class SyncEvaluationRows
{
    public function __invoke(Evaluation $evaluation, ?IndividualPlan $plan): void
    {
        if ($evaluation->isClosed()) {
            return;
        }

        if ($plan !== null) {
            $plan->loadMissing('modules');
            $current = EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->get()->keyBy('plan_module_id');
            $planModuleIds = [];

            foreach ($plan->modules as $position => $planModule) {
                $planModuleIds[] = $planModule->id;
                $row = $current->get($planModule->id);
                if ($row === null) {
                    EvaluationModuleGrade::query()->create([
                        'evaluation_id' => $evaluation->id,
                        'plan_module_id' => $planModule->id,
                        'module_id' => $planModule->module_id,
                        'module_number_snapshot' => $planModule->module_number_snapshot,
                        'module_name_snapshot' => $planModule->module_name_snapshot,
                        'position' => $position,
                    ]);
                } elseif ($row->position !== $position) {
                    $row->position = $position;
                    $row->save();
                }
            }

            foreach ($current as $planModuleId => $row) {
                if (! in_array((int) $planModuleId, $planModuleIds, true)) {
                    $row->delete();
                }
            }
        }

        $existing = EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->pluck('evaluation_competency_id')->all();
        foreach (EvaluationCompetency::query()->ordered()->get() as $competency) {
            if (! in_array($competency->id, array_map('intval', $existing), true)) {
                EvaluationCompetencyGrade::query()->create([
                    'evaluation_id' => $evaluation->id,
                    'evaluation_competency_id' => $competency->id,
                ]);
            }
        }
    }
}
