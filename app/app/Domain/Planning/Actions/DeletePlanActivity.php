<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Planning\Models\PlanActivity;
use Illuminate\Support\Facades\DB;

/** Removes an activity and renumbers the others of its IE (positions 1..n). */
final class DeletePlanActivity
{
    public function __invoke(PlanActivity $activity): void
    {
        DB::transaction(function () use ($activity): void {
            $outcomeId = $activity->plan_outcome_id;
            $activity->delete();

            $position = 0;
            foreach (PlanActivity::query()->where('plan_outcome_id', $outcomeId)->orderBy('position')->orderBy('id')->get() as $sibling) {
                $position++;
                if ($sibling->position !== $position) {
                    $sibling->position = $position;
                    $sibling->save();
                }
            }
        });
    }
}
