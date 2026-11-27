<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\TutorCycle;
use App\Domain\Placements\Exceptions\NotATutor;
use App\Models\User;
use App\Support\Logging\SecurityLog;

/**
 * RF-TUT-05: the admin adds a cycle to a tutor by hand (origin=manual). An existing auto
 * entry becomes manual, so it survives when the tutor no longer has students of the cycle.
 */
final class AddTutorCycle
{
    public function __invoke(User $tutor, Cycle $cycle): TutorCycle
    {
        if (! $tutor->isTutor()) {
            throw NotATutor::user($tutor->id);
        }

        $entry = TutorCycle::query()->firstOrNew(['user_id' => $tutor->id, 'cycle_id' => $cycle->id]);
        $entry->origin = TutorCycleOrigin::Manual;
        $entry->save();

        SecurityLog::event('tutor_cycle_added', ['tutor_id' => $tutor->id, 'cycle_id' => $cycle->id]);

        return $entry;
    }
}
