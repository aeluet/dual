<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Models\IndividualPlan;
use App\Models\User;

/**
 * Returns the plan of a placement, creating it as a draft the first time (one per placement).
 * Authorisation (IndividualPlanPolicy::create) is the caller's job.
 */
final class StartPlan
{
    public function __invoke(Placement $placement, User $by): IndividualPlan
    {
        $plan = IndividualPlan::query()->firstOrNew(['placement_id' => $placement->id]);
        if (! $plan->exists) {
            $plan->created_by = $by->id;
            $plan->save();
        }

        return $plan;
    }
}
