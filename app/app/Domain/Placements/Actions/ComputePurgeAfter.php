<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Placements\Models\Placement;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * purge_after = start point + retention years (RF-RET-01, A-7).
 * The start point is still pending (P-5, ADR-0021): config('dual.retention.anchor') =
 *  - academic_year_end (spec proposal, default): end of the academic year;
 *  - placement_end: the placement's own ends_on (falls back to the academic year end).
 * Change the rule only here; PlacementObserver applies it on save, PurgeCandidates fills the gaps.
 */
final class ComputePurgeAfter
{
    public const ANCHOR_ACADEMIC_YEAR_END = 'academic_year_end';

    public const ANCHOR_PLACEMENT_END = 'placement_end';

    private int $retentionYears;

    public function __construct(?int $retentionYears = null)
    {
        $this->retentionYears = $retentionYears ?? (int) config('dual.retention_years', 2);
    }

    public function __invoke(?CarbonInterface $academicYearEndsOn): ?CarbonImmutable
    {
        if ($academicYearEndsOn === null) {
            return null;
        }

        return CarbonImmutable::instance($academicYearEndsOn)->startOfDay()->addYearsNoOverflow($this->retentionYears);
    }

    public function forPlacement(Placement $placement): ?CarbonImmutable
    {
        if (self::anchor() === self::ANCHOR_PLACEMENT_END && $placement->ends_on !== null) {
            return ($this)($placement->ends_on);
        }

        $endsOn = AcademicYear::query()->whereKey($placement->academic_year_id)->value('ends_on');

        return ($this)($endsOn !== null ? CarbonImmutable::parse((string) $endsOn) : null);
    }

    public static function anchor(): string
    {
        return config('dual.retention.anchor') === self::ANCHOR_PLACEMENT_END ? self::ANCHOR_PLACEMENT_END : self::ANCHOR_ACADEMIC_YEAR_END;
    }
}
