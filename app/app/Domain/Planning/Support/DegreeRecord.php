<?php

namespace App\Domain\Planning\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * One degree 1–5 given to a plan IE in a follow-up (P-3: per IE, ADR-0019), as plain values
 * for MatrixBuilder / CoverageCalculator.
 */
final readonly class DegreeRecord
{
    public const MIN = 1;

    public const MAX = 5;

    public function __construct(
        public int $planOutcomeId,
        public CarbonImmutable $heldOn,
        public int $degree,
        public int $sequence,
    ) {
        if ($degree < self::MIN || $degree > self::MAX) {
            throw new InvalidArgumentException("Degree {$degree} is outside 1-5.");
        }
    }
}
