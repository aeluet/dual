<?php

namespace App\Domain\Planning\Support;

use Carbon\CarbonImmutable;

/**
 * Matrix row: an activity of a plan IE. $planned has one entry per matrix month
 * ('Y-m' => true when the month is inside the planned range).
 */
final readonly class MatrixActivityRow
{
    /**
     * @param  array<string, bool>  $planned
     */
    public function __construct(
        public int $planActivityId,
        public string $description,
        public ?CarbonImmutable $plannedFrom,
        public ?CarbonImmutable $plannedTo,
        public array $planned,
    ) {}
}
