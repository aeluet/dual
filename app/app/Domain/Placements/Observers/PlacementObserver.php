<?php

namespace App\Domain\Placements\Observers;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Placements\Actions\ComputePurgeAfter;
use App\Domain\Placements\Actions\SyncCompleteness;
use App\Domain\Placements\Models\Placement;
use Carbon\CarbonImmutable;

final class PlacementObserver
{
    public function __construct(
        private readonly ComputePurgeAfter $computePurgeAfter,
        private readonly SyncCompleteness $syncCompleteness,
    ) {}

    /** purge_after is computed from Phase 1 on (A-7). */
    public function saving(Placement $placement): void
    {
        if ($placement->isDirty('academic_year_id') || $placement->purge_after === null) {
            $endsOn = AcademicYear::query()->whereKey($placement->academic_year_id)->value('ends_on');
            $placement->purge_after = ($this->computePurgeAfter)($endsOn !== null ? CarbonImmutable::parse($endsOn) : null);
        }
    }

    public function saved(Placement $placement): void
    {
        ($this->syncCompleteness)($placement);
    }
}
