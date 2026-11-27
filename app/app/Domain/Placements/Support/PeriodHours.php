<?php

namespace App\Domain\Placements\Support;

final readonly class PeriodHours
{
    /**
     * @param  string|null  $hoursPerDay  decimal with 2 places ("6.50"), null when unknown
     */
    public function __construct(
        public int $days,
        public ?string $hoursPerDay,
        public ?int $totalHours,
    ) {}
}
