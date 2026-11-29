<?php

use App\Domain\Evaluation\Enums\ContributionMode;
use App\Domain\Evaluation\Support\GradeCalculator;
use App\Domain\Evaluation\Support\GradingRules;
use App\Domain\Shared\ValueObjects\Grade;

/*
| Spec §8.4 / RF-EVA-04, written before the code (plan §11, TDD).
|   mediaComp     = trunc1((C1+…+C5) / 5)
|   notaEmpresa_m = trunc1(0,70 · IE_m + 0,30 · mediaComp)
|   aportación_m  = trunc1(0,25 · notaEmpresa_m)        ← C-11: truncate | two_decimals
| Everything in integer tenths with intdiv: no float is ever involved.
*/

/** @param list<string> $values */
function grades(array $values): array
{
    return array_map(fn (string $v) => Grade::fromDecimal($v), $values);
}

function calculator(ContributionMode $mode = ContributionMode::Truncate): GradeCalculator
{
    return new GradeCalculator(new GradingRules(70, 30, 25, $mode));
}

it('computes the worked example of the spec (§8.4)', function () {
    $result = calculator()->module(Grade::fromDecimal('8.0'), calculator()->competencyAverage(grades(['7', '8', '6', '9', '7'])));

    expect($result->competencyAverage->tenths)->toBe(74)          // 7,4
        ->and($result->companyGrade->tenths)->toBe(78)            // 7,82 → 7,8
        ->and($result->contribution->toDecimalString())->toBe('1.9'); // 1,95 → 1,9
});

it('applies the formula to a table of cases, including float traps', function (string $ie, array $competencies, string $avg, string $company, string $contribution) {
    $calc = calculator();
    $average = $calc->competencyAverage(grades($competencies));
    $module = $calc->module(Grade::fromDecimal($ie), $average);

    expect($average->toDecimalString())->toBe($avg)
        ->and($module->companyGrade->toDecimalString())->toBe($company)
        ->and($module->contribution->toDecimalString())->toBe($contribution);
})->with([
    'spec example' => ['8.0', ['7', '8', '6', '9', '7'], '7.4', '7.8', '1.9'],
    'all zero' => ['0', ['0', '0', '0', '0', '0'], '0.0', '0.0', '0.0'],
    'all ten' => ['10', ['10', '10', '10', '10', '10'], '10.0', '10.0', '2.5'],
    // 6,99 → 6,9: the average 6,98 is truncated, never rounded up to 7,0
    'average 6,98 truncated' => ['7.0', ['7', '7', '7', '7', '6.9'], '6.9', '6.9', '1.7'],
    'input 6,99 truncated' => ['6.99', ['6.99', '6.99', '6.99', '6.99', '6.99'], '6.9', '6.9', '1.7'],
    // Float traps: floor((0.7·IE + 0.3·avg)·10) gives one tenth less in all of these.
    'float trap 5,2/5,2' => ['5.2', ['5.2', '5.2', '5.2', '5.2', '5.2'], '5.2', '5.2', '1.3'],
    'float trap 5,0/9,0' => ['5.0', ['9', '9', '9', '9', '9'], '9.0', '6.2', '1.5'],
    'float trap 5,1/6,1' => ['5.1', ['6.1', '6.1', '6.1', '6.1', '6.1'], '6.1', '5.4', '1.3'],
    'float trap 0,0/9,0' => ['0', ['9', '9', '9', '9', '9'], '9.0', '2.7', '0.6'],
    'float trap 0,1/0,1' => ['0.1', ['0.1', '0.1', '0.1', '0.1', '0.1'], '0.1', '0.1', '0.0'],
    'float trap 8,0 (0.7·8·10 = 55,99…)' => ['8.0', ['8', '8', '8', '8', '8'], '8.0', '8.0', '2.0'],
    'mixed decimals' => ['7.3', ['7.3', '7.1', '6.9', '7.0', '7.2'], '7.1', '7.2', '1.8'],
    'average 6,66 truncated' => ['6.6', ['6.6', '6.6', '6.6', '6.6', '6.7'], '6.6', '6.6', '1.6'],
]);

it('shows that the naive float formula would be wrong for the trap cases', function () {
    // Documents why §8.4 forbids floats: this is what a float implementation would compute.
    expect((int) floor((0.7 * 5.2 + 0.3 * 5.2) * 10))->toBe(51)
        ->and(calculator()->companyGrade(Grade::fromDecimal('5.2'), Grade::fromDecimal('5.2'))->tenths)->toBe(52);
});

it('keeps two decimals in the contribution when C-11 says so', function (string $company, string $truncated, string $twoDecimals) {
    $grade = Grade::fromDecimal($company);

    expect(calculator(ContributionMode::Truncate)->contribution($grade)->toDecimalString())->toBe($truncated)
        ->and(calculator(ContributionMode::TwoDecimals)->contribution($grade)->toDecimalString())->toBe($twoDecimals);
})->with([
    ['7.8', '1.9', '1.95'],
    ['10', '2.5', '2.50'],
    ['0', '0.0', '0.00'],
    ['6.9', '1.7', '1.72'],   // 1,725 → 1,72 (still truncated at the second decimal)
    ['3.3', '0.8', '0.82'],
]);

it('evaluates every module of a plan at once with one competency average', function () {
    $result = calculator()->evaluate(
        ['mod-a' => Grade::fromDecimal('8.0'), 'mod-b' => Grade::fromDecimal('5.0')],
        grades(['7', '8', '6', '9', '7']),
    );

    expect($result->competencyAverage->tenths)->toBe(74)
        ->and(array_keys($result->modules))->toBe(['mod-a', 'mod-b'])
        ->and($result->modules['mod-a']->companyGrade->tenths)->toBe(78)
        ->and($result->modules['mod-b']->companyGrade->tenths)->toBe(57)  // 3,5 + 2,22 = 5,72
        ->and($result->modules['mod-b']->contribution->toDecimalString())->toBe('1.4');
});

it('requires at least one competency grade', function () {
    calculator()->competencyAverage([]);
})->throws(InvalidArgumentException::class);

it('reads the weights and the C-11 mode from config(dual.grading) — the single switch', function () {
    expect(GradingRules::fromConfig()->contributionMode)->toBe(ContributionMode::Truncate);

    config(['dual.grading.contribution_mode' => 'two_decimals']);
    $calc = app(GradeCalculator::class);

    expect($calc->contribution(Grade::fromDecimal('7.8'))->toDecimalString())->toBe('1.95')
        ->and($calc->rules()->outcomesWeight)->toBe(70)
        ->and($calc->rules()->competenciesWeight)->toBe(30)
        ->and($calc->rules()->moduleWeight)->toBe(25);
});

it('refuses weights that do not add up to 100 % or an unknown mode', function (array $grading) {
    config(['dual.grading' => array_merge(config('dual.grading'), $grading)]);
    GradingRules::fromConfig();
})->throws(InvalidArgumentException::class)->with([
    [['outcomes_weight' => 60]],
    [['module_weight' => 101]],
    [['contribution_mode' => 'round']],
]);
