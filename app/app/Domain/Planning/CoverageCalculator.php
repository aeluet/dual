<?php

namespace App\Domain\Planning;

use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Support\Coverage;
use App\Domain\Planning\Support\DegreeRecord;

/**
 * RF-PLA-05: share of the plan IE graded at least once in the closed follow-ups.
 *
 *   app(CoverageCalculator::class)->forPlan($plan)->needsWarning($final3of3Closed)
 *   (new CoverageCalculator)->calculate($planOutcomeIds, $degrees)   // pure, unit-tested
 */
final class CoverageCalculator
{
    public function __construct(private readonly ?PlanDegrees $degrees = null) {}

    public function forPlan(IndividualPlan $plan): Coverage
    {
        $ids = PlanOutcome::query()
            ->whereIn('plan_module_id', $plan->modules()->select('plan_modules.id'))
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $this->calculate(array_values($ids), ($this->degrees ?? new PlanDegrees)->forPlan($plan));
    }

    /**
     * @param  list<int>  $planOutcomeIds
     * @param  list<DegreeRecord>  $degrees
     */
    public function calculate(array $planOutcomeIds, array $degrees): Coverage
    {
        $worked = [];
        foreach ($degrees as $record) {
            $worked[$record->planOutcomeId] = true;
        }

        $missing = [];
        $count = 0;
        foreach (array_values(array_unique($planOutcomeIds)) as $id) {
            if (isset($worked[$id])) {
                $count++;
            } else {
                $missing[] = $id;
            }
        }

        $total = $count + count($missing);

        return new Coverage(
            total: $total,
            worked: $count,
            percent: $total > 0 ? intdiv($count * 100, $total) : 0,
            missing: $missing,
        );
    }
}
