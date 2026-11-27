<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use Carbon\CarbonImmutable;

/**
 * RF-EXP-03, ADR-0015: status is derived on every save; this re-saves only the placements
 * whose dates have moved them into another state since (e.g. today >= starts_on).
 * Closed placements never change by date. Run daily by `dual:refresh-statuses`.
 */
final class RefreshStatuses
{
    public function __construct(private readonly ComputeStatus $computeStatus) {}

    /** @return int number of placements whose status changed */
    public function __invoke(?CarbonImmutable $today = null, bool $dryRun = false): int
    {
        $today ??= CarbonImmutable::today();
        $changed = 0;

        Placement::query()
            ->where('status', '!=', PlacementStatus::Closed->value)
            ->select(['id', 'student_id', 'academic_year_id', 'cycle_id', 'company_id', 'tutor_id', 'status', 'starts_on', 'ends_on', 'withdrawn_on', 'completed_at', 'purge_after'])
            ->chunkById(500, function ($placements) use ($today, $dryRun, &$changed): void {
                foreach ($placements as $placement) {
                    if ($this->computeStatus->forPlacement($placement, $today) === $placement->status) {
                        continue;
                    }
                    $changed++;
                    if (! $dryRun) {
                        // The observer recomputes the status (with today's date) and logs the change.
                        $placement->save();
                    }
                }
            });

        return $changed;
    }
}
