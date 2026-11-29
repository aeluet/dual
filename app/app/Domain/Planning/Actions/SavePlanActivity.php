<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanOutcome;
use Carbon\CarbonImmutable;

/**
 * Adds or edits an activity (eginkizuna) of a plan IE with its optional planned months
 * (RF-PLA-02). Months are stored as the first day of the month; a reversed range is swapped.
 * New activities go to the end. Validation and authorisation are the caller's job.
 */
final class SavePlanActivity
{
    public function __invoke(PlanOutcome $outcome, string $description, ?CarbonImmutable $from, ?CarbonImmutable $to, ?PlanActivity $activity = null): PlanActivity
    {
        $from = $from?->startOfMonth()->startOfDay();
        $to = $to?->startOfMonth()->startOfDay();
        if ($from !== null && $to !== null && $to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        if ($activity === null) {
            $activity = new PlanActivity(['plan_outcome_id' => $outcome->id]);
            $activity->position = ((int) PlanActivity::query()->where('plan_outcome_id', $outcome->id)->max('position')) + 1;
        } elseif ($activity->plan_outcome_id !== $outcome->id) {
            throw new \InvalidArgumentException('The activity belongs to another IE.');
        }

        $activity->description = trim($description);
        $activity->planned_from = $from;
        $activity->planned_to = $to;
        $activity->save();

        return $activity;
    }
}
