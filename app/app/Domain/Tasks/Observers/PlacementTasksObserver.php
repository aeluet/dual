<?php

namespace App\Domain\Tasks\Observers;

use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Actions\SyncPlacementTasks;

/**
 * A-6: when starts_on/ends_on change (re-import or manual edit) the pending, not-moved tasks
 * are recalculated. On a tutor change the pending tasks follow the new tutor (ADR-08).
 * Registered by App\Providers\WorkflowServiceProvider (the Placement model is not edited).
 */
final class PlacementTasksObserver
{
    public function __construct(private readonly SyncPlacementTasks $sync) {}

    public function updated(Placement $placement): void
    {
        if ($placement->wasChanged(['starts_on', 'ends_on'])) {
            ($this->sync)($placement);

            return;
        }

        if ($placement->wasChanged('tutor_id')) {
            $this->sync->reassign($placement);
        }
    }
}
