<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanTemplate;
use App\Domain\Planning\Support\PlanPayload;
use App\Models\User;

/**
 * Saves the selection of a plan (modules + IE + activities, without months) as a template of
 * the tutor for the placement's cycle (RF-PLA-06). Same name = overwritten.
 */
final class SavePlanTemplate
{
    public function __invoke(IndividualPlan $plan, User $owner, string $name): PlanTemplate
    {
        $cycleId = (int) $plan->placement()->value('cycle_id');

        $template = PlanTemplate::query()->firstOrNew([
            'owner_id' => $owner->id,
            'cycle_id' => $cycleId,
            'name' => trim($name),
        ]);
        $template->owner_id = $owner->id;
        $template->payload = PlanPayload::fromPlan($plan, withMonths: false);
        $template->save();

        return $template;
    }
}
