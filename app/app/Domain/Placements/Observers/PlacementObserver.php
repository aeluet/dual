<?php

namespace App\Domain\Placements\Observers;

use App\Domain\Placements\Actions\ComputePurgeAfter;
use App\Domain\Placements\Actions\ComputeStatus;
use App\Domain\Placements\Actions\SyncCompleteness;
use App\Domain\Placements\Models\Placement;

final class PlacementObserver
{
    public function __construct(
        private readonly ComputePurgeAfter $computePurgeAfter,
        private readonly SyncCompleteness $syncCompleteness,
        private readonly ComputeStatus $computeStatus,
    ) {}

    /**
     * status is always derived (RF-EXP-03, A-4); dual:refresh-statuses (E5) re-saves daily for date changes.
     * purge_after is computed from Phase 1 on (A-7).
     */
    public function saving(Placement $placement): void
    {
        $placement->status = $this->computeStatus->forPlacement($placement);

        // E15 (P-5): with the placement_end anchor a new ends_on also moves the date.
        $anchorMoved = ComputePurgeAfter::anchor() === ComputePurgeAfter::ANCHOR_PLACEMENT_END && $placement->isDirty('ends_on');
        if ($placement->isDirty('academic_year_id') || $anchorMoved || $placement->purge_after === null) {
            $placement->purge_after = $this->computePurgeAfter->forPlacement($placement);
        }
    }

    public function saved(Placement $placement): void
    {
        ($this->syncCompleteness)($placement);
    }
}
