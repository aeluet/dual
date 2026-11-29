<?php

use App\Domain\Planning\CoverageCalculator;
use App\Domain\Planning\Support\DegreeRecord;
use Carbon\CarbonImmutable;

/*
| RF-PLA-05 (TDD): % of the plan IE worked at least once in the follow-ups, and the warning
| while IE are still unworked before the Jarraipena 3/3 is closed. Pure, no database.
*/

function deg(int $outcome, int $degree = 3, int $sequence = 1): DegreeRecord
{
    return new DegreeRecord($outcome, CarbonImmutable::parse('2026-10-10'), $degree, $sequence);
}

it('computes the share of IE worked at least once', function (array $outcomes, array $degrees, int $worked, int $percent, array $missing) {
    $coverage = (new CoverageCalculator)->calculate($outcomes, $degrees);

    expect($coverage->total)->toBe(count($outcomes))
        ->and($coverage->worked)->toBe($worked)
        ->and($coverage->percent)->toBe($percent)
        ->and($coverage->missing)->toBe($missing);
})->with([
    'nothing worked' => [[1, 2, 3, 4], [], 0, 0, [1, 2, 3, 4]],
    'one of four' => [[1, 2, 3, 4], [deg(2)], 1, 25, [1, 3, 4]],
    'counted once even if graded twice' => [[1, 2, 3, 4], [deg(2), deg(2, 5, 2)], 1, 25, [1, 3, 4]],
    'percentage truncated, never rounded up' => [[1, 2, 3], [deg(1), deg(3)], 2, 66, [2]],
    'all worked' => [[1, 2], [deg(1), deg(2, 1)], 2, 100, []],
    'degrees of IE outside the plan are ignored (RF-PLA-03)' => [[1, 2], [deg(9)], 0, 0, [1, 2]],
    'empty plan' => [[], [deg(1)], 0, 0, []],
]);

it('warns while IE are unworked and the last follow-up is not closed', function (array $degrees, bool $finalClosed, bool $warn) {
    $coverage = (new CoverageCalculator)->calculate([1, 2], $degrees);

    expect($coverage->needsWarning($finalClosed))->toBe($warn);
})->with([
    'missing IE, 3/3 still open' => [[deg(1)], false, true],
    'missing IE, 3/3 already closed: too late to warn' => [[deg(1)], true, false],
    'everything worked' => [[deg(1), deg(2)], false, false],
]);

it('never warns on an empty plan', function () {
    expect((new CoverageCalculator)->calculate([], [])->needsWarning(false))->toBeFalse();
});

it('reports completeness', function () {
    $calc = new CoverageCalculator;

    expect($calc->calculate([1], [deg(1)])->isComplete())->toBeTrue()
        ->and($calc->calculate([1, 2], [deg(1)])->isComplete())->toBeFalse();
});
