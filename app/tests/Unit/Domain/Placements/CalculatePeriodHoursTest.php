<?php

use App\Domain\Placements\Actions\CalculatePeriodHours;
use App\Domain\Placements\Support\PeriodData;
use Carbon\CarbonImmutable;

function e5Period(string $from, string $to, array $weekdays, ?string $s1 = null, ?string $e1 = null, ?string $s2 = null, ?string $e2 = null, bool $rotating = false, ?string $hours = null): PeriodData
{
    return new PeriodData(CarbonImmutable::parse($from), CarbonImmutable::parse($to), $weekdays, $s1, $e1, $s2, $e2, $rotating, $hours);
}

it('counts the selected weekdays inclusively', function () {
    // 2026-09-07 is a Monday; two full weeks Monday-Friday = 10 days.
    $result = (new CalculatePeriodHours)(e5Period('2026-09-07', '2026-09-18', ['L', 'M', 'X', 'J', 'V'], '08:00', '14:00'));

    expect($result->days)->toBe(10)
        ->and($result->hoursPerDay)->toBe('6.00')
        ->and($result->totalHours)->toBe(60);
});

it('adds two time slots (split shift)', function () {
    $result = (new CalculatePeriodHours)(e5Period('2026-09-07', '2026-09-07', ['L'], '08:00', '13:30', '15:00', '17:00'));

    expect($result->hoursPerDay)->toBe('7.50')->and($result->totalHours)->toBe(8);
});

it('uses the typed hours per day with rotating shifts', function () {
    $result = (new CalculatePeriodHours)(e5Period('2026-09-07', '2026-09-13', ['L', 'M', 'X', 'J', 'V', 'S', 'D'], '06:00', '14:00', rotating: true, hours: '7,5'));

    expect($result->days)->toBe(7)->and($result->hoursPerDay)->toBe('7.50')->and($result->totalHours)->toBe(53);
});

it('supports night slots that end after midnight', function () {
    $result = (new CalculatePeriodHours)(e5Period('2026-09-07', '2026-09-07', ['L'], '22:00', '06:00'));

    expect($result->hoursPerDay)->toBe('8.00');
});

it('returns no hours when nothing is known, and zero days for empty or reversed ranges', function () {
    $calc = new CalculatePeriodHours;

    expect($calc(e5Period('2026-09-07', '2026-09-18', ['L']))->totalHours)->toBeNull()
        ->and($calc(e5Period('2026-09-07', '2026-09-18', []))->days)->toBe(0)
        ->and($calc(e5Period('2026-09-18', '2026-09-07', ['L']))->days)->toBe(0);
});

it('ignores invalid times and hours', function (?string $start, ?string $end, ?string $hours, ?string $expected) {
    $result = (new CalculatePeriodHours)(e5Period('2026-09-07', '2026-09-07', ['L'], $start, $end, hours: $hours));

    expect($result->hoursPerDay)->toBe($expected);
})->with([
    ['25:00', '26:00', null, null],
    ['aa', '10:00', '4', '4.00'],
    [null, null, '0', null],
    [null, null, '30', null],
    [null, null, '6.25', '6.25'],
]);
