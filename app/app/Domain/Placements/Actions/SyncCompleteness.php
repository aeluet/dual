<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Models\Placement;
use Carbon\CarbonImmutable;

/**
 * Keeps placements.completed_at in line with IsComplete and fires
 * PlacementBecameComplete exactly when the placement turns complete (E6 → E8 TaskGenerator).
 * Called by PlacementObserver/StudentObserver after every save.
 */
final class SyncCompleteness
{
    public function __construct(private readonly IsComplete $isComplete) {}

    /** @return bool true when the placement has just become complete */
    public function __invoke(Placement $placement): bool
    {
        $complete = ($this->isComplete)($placement);

        if ($complete && $placement->completed_at === null) {
            $placement->completed_at = CarbonImmutable::now();
            $placement->saveQuietly();

            PlacementBecameComplete::dispatch($placement);

            return true;
        }

        if (! $complete && $placement->completed_at !== null) {
            $placement->completed_at = null;
            $placement->saveQuietly();
        }

        return false;
    }
}
