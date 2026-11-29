<?php

namespace App\Domain\Reflections\Support;

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Enums\ReflectionState;
use App\Domain\Reflections\Models\StudentReflection;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Calendar rules of the monthly reflection (RF-REF-01/03). Pure, no database access:
 *
 *  - one reflection per calendar month touched by [starts_on, ends_on] (both included);
 *  - a month is writable only while it is the current month (until its last day, 23:59:59):
 *    earlier months are read only, later ones are not open yet;
 *  - withdrawn placements accept no more writing.
 *
 * Months are 'YYYY-MM' strings (student_reflections.month).
 */
final class ReflectionMonths
{
    public const FORMAT = 'Y-m';

    /** @return list<string> */
    public static function forPlacement(Placement $placement): array
    {
        if ($placement->starts_on === null || $placement->ends_on === null) {
            return [];
        }

        return self::between($placement->starts_on, $placement->ends_on);
    }

    /** @return list<string> */
    public static function between(CarbonInterface $startsOn, CarbonInterface $endsOn): array
    {
        $month = CarbonImmutable::instance($startsOn)->startOfMonth();
        $last = CarbonImmutable::instance($endsOn)->startOfMonth();

        $months = [];
        while ($month->lessThanOrEqualTo($last) && count($months) < 36) {
            $months[] = $month->format(self::FORMAT);
            $month = $month->addMonthNoOverflow();
        }

        return $months;
    }

    public static function of(CarbonInterface $date): string
    {
        return CarbonImmutable::instance($date)->format(self::FORMAT);
    }

    public static function isValid(string $month): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;
    }

    public static function belongsTo(Placement $placement, string $month): bool
    {
        return in_array($month, self::forPlacement($placement), true);
    }

    /** First day of the month. */
    public static function start(string $month): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!'.self::FORMAT, $month)->startOfMonth();
    }

    /** Last day of the month: the reflection is editable until then (RF-REF-03). */
    public static function deadline(string $month): CarbonImmutable
    {
        return self::start($month)->endOfMonth()->startOfDay();
    }

    /** The student can still write (or change) this month's reflection. */
    public static function isEditable(Placement $placement, string $month, ?CarbonInterface $now = null): bool
    {
        $now = CarbonImmutable::instance($now ?? CarbonImmutable::now());

        return $placement->status !== PlacementStatus::Withdrawn
            && self::isValid($month)
            && self::belongsTo($placement, $month)
            && self::of($now) === $month;
    }

    /** The month whose reflection the student has to write today, if any. */
    public static function current(Placement $placement, ?CarbonInterface $now = null): ?string
    {
        $month = self::of($now ?? CarbonImmutable::now());

        return self::belongsTo($placement, $month) ? $month : null;
    }

    public static function state(string $month, ?StudentReflection $reflection, ?CarbonInterface $now = null): ReflectionState
    {
        if ($reflection?->submitted_at !== null) {
            return ReflectionState::Submitted;
        }

        $current = self::of($now ?? CarbonImmutable::now());

        return match (true) {
            $month > $current => ReflectionState::Upcoming,
            $month < $current => ReflectionState::Missed,
            $reflection !== null => ReflectionState::Draft,
            default => ReflectionState::Pending,
        };
    }

    /** Translated "month year" ("2026ko azaroa" / "noviembre de 2026"). */
    public static function label(string $month): string
    {
        $date = self::start($month);

        return (string) __('reflections.month_label', [
            'month' => __('reflections.months.'.$date->month),
            'year' => $date->year,
        ]);
    }
}
