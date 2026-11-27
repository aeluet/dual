<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\TutorCycle;
use App\Domain\Placements\Exceptions\CycleStillInUse;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use App\Support\Logging\SecurityLog;

/**
 * RF-TUT-05: the admin removes a cycle from a tutor. Refused while the tutor still has
 * placements of that cycle (the cycle would come back as auto anyway).
 */
final class RemoveTutorCycle
{
    public function __invoke(User $tutor, Cycle $cycle): void
    {
        $inUse = Placement::query()->where('tutor_id', $tutor->id)->where('cycle_id', $cycle->id)->count();
        if ($inUse > 0) {
            throw new CycleStillInUse($inUse);
        }

        TutorCycle::query()->where('user_id', $tutor->id)->where('cycle_id', $cycle->id)->delete();

        SecurityLog::event('tutor_cycle_removed', ['tutor_id' => $tutor->id, 'cycle_id' => $cycle->id]);
    }
}
