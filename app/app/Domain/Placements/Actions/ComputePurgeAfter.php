<?php

namespace App\Domain\Placements\Actions;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * purge_after = end of the academic year + retention years (RF-RET-01, A-7).
 * The start point of the period is still pending (P-5); change it only here.
 */
final class ComputePurgeAfter
{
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
}
