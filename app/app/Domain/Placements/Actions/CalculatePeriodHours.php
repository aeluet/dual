<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Support\PeriodData;
use App\Domain\Placements\Support\PeriodHours;
use Carbon\CarbonImmutable;

/**
 * Days and hours of a manual period (RF-ALT-02).
 *
 * days       = calendar days between starts_on and ends_on (inclusive) whose weekday is selected.
 *              Public holidays are not known by the app and are not discounted.
 * hours/day  = length of slot 1 + slot 2. With rotating shifts, or without slots, the
 *              hours/day typed by the user are used instead.
 * total      = days × hours/day, rounded to the nearest hour. Computed in minutes (integers).
 */
final class CalculatePeriodHours
{
    /** ISO day of week (1 = Monday) → letter used by the calendar .xls. */
    private const LETTERS = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];

    public function __invoke(PeriodData $period): PeriodHours
    {
        $days = $this->countDays($period->startsOn, $period->endsOn, $period->weekdays);
        $minutes = $this->minutesPerDay($period);

        if ($minutes === null) {
            return new PeriodHours($days, null, null);
        }

        return new PeriodHours(
            days: $days,
            hoursPerDay: number_format($minutes / 60, 2, '.', ''),
            totalHours: intdiv($days * $minutes + 30, 60),
        );
    }

    /**
     * @param  list<string>  $weekdays
     */
    public function countDays(CarbonImmutable $from, CarbonImmutable $to, array $weekdays): int
    {
        $selected = array_values(array_intersect(array_map('strtoupper', $weekdays), PlacementPeriod::WEEKDAYS));
        if ($selected === [] || $to->lt($from)) {
            return 0;
        }

        $count = 0;
        for ($day = $from->startOfDay(); $day->lte($to); $day = $day->addDay()) {
            if (in_array(self::LETTERS[$day->dayOfWeekIso], $selected, true)) {
                $count++;
            }
        }

        return $count;
    }

    private function minutesPerDay(PeriodData $period): ?int
    {
        $slots = $this->slotMinutes($period->slot1Start, $period->slot1End) + $this->slotMinutes($period->slot2Start, $period->slot2End);

        if (! $period->rotatingShifts && $slots > 0) {
            return $slots;
        }

        $typed = self::parseHours($period->hoursPerDay);

        return $typed ?? ($slots > 0 ? $slots : null);
    }

    private function slotMinutes(?string $start, ?string $end): int
    {
        $from = self::parseTime($start);
        $to = self::parseTime($end);
        if ($from === null || $to === null) {
            return 0;
        }

        // A slot that ends after midnight (night shift).
        return $to > $from ? $to - $from : $to + 1440 - $from;
    }

    /** "08:30" or "08:30:00" → minutes since midnight. */
    public static function parseTime(?string $value): ?int
    {
        if ($value === null || ! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim($value), $m)) {
            return null;
        }

        $hours = (int) $m[1];
        $minutes = (int) $m[2];

        return $hours < 24 && $minutes < 60 ? $hours * 60 + $minutes : null;
    }

    /** "7,5" / "7.5" → 450 minutes. */
    public static function parseHours(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $normalized = str_replace(',', '.', trim($value));
        if (! is_numeric($normalized) || (float) $normalized <= 0 || (float) $normalized > 24) {
            return null;
        }

        return (int) round((float) $normalized * 60);
    }
}
