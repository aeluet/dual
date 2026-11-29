<?php

namespace App\Domain\Planning\Actions;

use App\Domain\Planning\Models\PlanActivity;
use Illuminate\Support\Facades\DB;

/**
 * Moves an activity one place up (-1) or down (+1) inside its IE: the keyboard/button
 * alternative to drag and drop (SC 2.5.7, spec §10.2). Positions are renumbered 1..n.
 * Returns false when it is already first/last.
 */
final class MovePlanActivity
{
    public function __invoke(PlanActivity $activity, int $direction): bool
    {
        if ($direction !== -1 && $direction !== 1) {
            throw new \InvalidArgumentException('Direction must be -1 or 1.');
        }

        return DB::transaction(function () use ($activity, $direction): bool {
            $siblings = PlanActivity::query()
                ->where('plan_outcome_id', $activity->plan_outcome_id)
                ->orderBy('position')->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->values();

            $index = $siblings->search(fn (PlanActivity $a): bool => $a->id === $activity->id);
            $target = $index === false ? false : $index + $direction;
            if ($index === false || $target < 0 || $target >= $siblings->count()) {
                return false;
            }

            $ordered = $siblings->all();
            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
            foreach ($ordered as $i => $sibling) {
                if ($sibling->position !== $i + 1) {
                    $sibling->position = $i + 1;
                    $sibling->save();
                }
            }

            return true;
        });
    }
}
