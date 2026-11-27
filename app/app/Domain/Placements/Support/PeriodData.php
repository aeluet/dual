<?php

namespace App\Domain\Placements\Support;

use Carbon\CarbonImmutable;

/**
 * A manually entered period (RF-ALT-02), same shape as a calendar .xls row:
 * dates, weekdays (L M X J V S D), one or two time slots, rotating shifts and hours/day.
 */
final readonly class PeriodData
{
    /**
     * @param  list<string>  $weekdays  subset of PlacementPeriod::WEEKDAYS
     * @param  string|null  $hoursPerDay  only used when there are no slots or with rotating shifts ("7.5")
     */
    public function __construct(
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        public array $weekdays,
        public ?string $slot1Start = null,
        public ?string $slot1End = null,
        public ?string $slot2Start = null,
        public ?string $slot2End = null,
        public bool $rotatingShifts = false,
        public ?string $hoursPerDay = null,
    ) {}
}
