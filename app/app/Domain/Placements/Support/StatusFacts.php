<?php

namespace App\Domain\Placements\Support;

use Carbon\CarbonImmutable;

/**
 * Everything ComputeStatus needs to know about a placement, as plain values.
 */
final readonly class StatusFacts
{
    public function __construct(
        public ?CarbonImmutable $startsOn,
        public ?CarbonImmutable $endsOn,
        public bool $withdrawn = false,
        public bool $planActive = false,
        public bool $evaluationCompleted = false,
        public bool $evaluationClosed = false,
    ) {}
}
