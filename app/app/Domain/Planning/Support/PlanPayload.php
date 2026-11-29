<?php

namespace App\Domain\Planning\Support;

use App\Domain\Planning\Models\IndividualPlan;

/**
 * Portable content of a plan (modules + IE + activities) by catalogue id, for templates and
 * "copy from another student of the same cycle" (RF-PLA-06):
 *
 *   list<array{module_id: int, outcomes: list<array{learning_outcome_id: int,
 *        activities: list<array{description: string, planned_from: ?string, planned_to: ?string}>}>}>
 *
 * Templates leave the months out (every placement has its own periods); copies keep them.
 */
final class PlanPayload
{
    /**
     * @return list<array{module_id: int, outcomes: list<array{learning_outcome_id: int, activities: list<array{description: string, planned_from: ?string, planned_to: ?string}>}>}>
     */
    public static function fromPlan(IndividualPlan $plan, bool $withMonths): array
    {
        $plan->load('modules.outcomes.activities');

        $payload = [];
        foreach ($plan->modules as $module) {
            if ($module->module_id === null) {
                continue;
            }
            $outcomes = [];
            foreach ($module->outcomes as $outcome) {
                if ($outcome->learning_outcome_id === null) {
                    continue;
                }
                $activities = [];
                foreach ($outcome->activities as $activity) {
                    $activities[] = [
                        'description' => $activity->description,
                        'planned_from' => $withMonths ? $activity->planned_from?->format('Y-m') : null,
                        'planned_to' => $withMonths ? $activity->planned_to?->format('Y-m') : null,
                    ];
                }
                $outcomes[] = ['learning_outcome_id' => $outcome->learning_outcome_id, 'activities' => $activities];
            }
            $payload[] = ['module_id' => $module->module_id, 'outcomes' => $outcomes];
        }

        return $payload;
    }
}
