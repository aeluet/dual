<?php

namespace App\Policies;

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Models\IndividualPlan;
use App\Models\User;

/**
 * Individual plan (spec §3 "Plan individual"): own tutor creates/edits; the student sees it
 * read only once it is active (RF-PLA-07); the admin does not see it (C-10). Nobody deletes it.
 */
class IndividualPlanPolicy
{
    /** The Plan tab of a placement (empty state included). */
    public function viewAny(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user) || $placement->belongsToStudentUser($user);
    }

    public function view(User $user, IndividualPlan $plan): bool
    {
        $placement = $this->placement($plan);

        return $placement->isTutoredBy($user)
            || ($plan->isActive() && $placement->belongsToStudentUser($user));
    }

    public function create(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    public function update(User $user, IndividualPlan $plan): bool
    {
        return $this->placement($plan)->isTutoredBy($user);
    }

    public function activate(User $user, IndividualPlan $plan): bool
    {
        return ! $plan->isActive() && $this->update($user, $plan);
    }

    public function delete(User $user, IndividualPlan $plan): bool
    {
        return false;
    }

    private function placement(IndividualPlan $plan): Placement
    {
        return $plan->relationLoaded('placement') ? $plan->placement : $plan->placement()->firstOrFail();
    }
}
