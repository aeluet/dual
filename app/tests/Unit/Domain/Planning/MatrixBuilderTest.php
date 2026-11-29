<?php

use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Support\DegreeRecord;
use App\Domain\Planning\Support\PlanMatrix;
use App\Support\Ui\ChipVariant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/*
| RF-PLA-04 (TDD): rows = module / IE / activity, columns = months of the student's real
| periods, each IE cell = the degree 1–5 recorded in the follow-ups (P-3: per IE, ADR-0019).
| Pure: in-memory models, no database.
*/

function d(string $date): CarbonImmutable
{
    return CarbonImmutable::parse($date);
}

/**
 * @param  list<array{0: int, 1: string, 2: list<array{0: int, 1: string, 2: list<array{0: string, 1: ?string, 2: ?string}>}>}>  $spec
 * @return Collection<int, PlanModule>
 */
function planTree(array $spec): Collection
{
    $modules = new Collection;
    $outcomeId = 100;
    $activityId = 1000;
    foreach ($spec as $m => [$number, $name, $outcomes]) {
        $module = (new PlanModule)->forceFill(['id' => $m + 1, 'module_number_snapshot' => $number, 'module_name_snapshot' => $name]);
        $outcomeModels = new Collection;
        foreach ($outcomes as [$oNumber, $text, $activities]) {
            $outcome = (new PlanOutcome)->forceFill(['id' => ++$outcomeId, 'number_snapshot' => $oNumber, 'text_snapshot' => $text]);
            $activityModels = new Collection;
            foreach ($activities as [$description, $from, $to]) {
                $activityModels->push((new PlanActivity)->forceFill([
                    'id' => ++$activityId,
                    'description' => $description,
                    'planned_from' => $from !== null ? d($from) : null,
                    'planned_to' => $to !== null ? d($to) : null,
                ]));
            }
            $outcome->setRelation('activities', $activityModels);
            $outcomeModels->push($outcome);
        }
        $module->setRelation('outcomes', $outcomeModels);
        $modules->push($module);
    }

    return $modules;
}

function oneOutcomePlan(): Collection
{
    return planTree([[1, 'WEB BEZEROA', [[1, 'IE bat', [['Formularioak', '2026-10-01', '2026-11-01']]]]]]);
}

it('takes the columns from the months of the real periods, in order and without gaps inside a period', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-11-15'), d('2027-01-10')], [d('2026-09-20'), d('2026-10-05')]],
        oneOutcomePlan(),
        [],
    );

    expect(array_map(fn ($m) => $m->key, $matrix->months))->toBe(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01']);
});

it('leaves out the months between two periods that the student does not spend in the company', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-09-01'), d('2026-10-31')], [d('2027-02-01'), d('2027-03-15')]],
        planTree([[1, 'M', [[1, 'IE', []]]]]),
        [],
    );

    expect(array_map(fn ($m) => $m->key, $matrix->months))->toBe(['2026-09', '2026-10', '2027-02', '2027-03']);
});

it('builds module, IE and activity rows from the snapshots', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-10-01'), d('2026-12-31')]],
        planTree([
            [3, 'DATU BASEAK', [[2, 'Kontsultak egiten ditu', [['SQL', null, null], ['Indizeak', null, null]]]]],
            [5, 'WEB ZERBITZARIA', [[1, 'Zerbitzaria konfiguratzen du', []]]],
        ]),
        [],
    );

    expect($matrix->modules)->toHaveCount(2)
        ->and($matrix->modules[0]->number)->toBe(3)
        ->and($matrix->modules[0]->name)->toBe('DATU BASEAK')
        ->and($matrix->modules[0]->outcomes[0]->number)->toBe(2)
        ->and($matrix->modules[0]->outcomes[0]->text)->toBe('Kontsultak egiten ditu')
        ->and(array_map(fn ($a) => $a->description, $matrix->modules[0]->outcomes[0]->activities))->toBe(['SQL', 'Indizeak'])
        ->and($matrix->modules[1]->outcomes[0]->activities)->toBe([])
        ->and($matrix->outcomeCount())->toBe(2)
        ->and($matrix->isEmpty())->toBeFalse();
});

it('puts each degree in the month of its follow-up, on the IE row', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-10-01'), d('2026-12-31')]],
        oneOutcomePlan(),
        [new DegreeRecord(101, d('2026-10-20'), 3, 1), new DegreeRecord(101, d('2026-12-02'), 5, 2)],
    );

    $outcome = $matrix->modules[0]->outcomes[0];
    expect($outcome->degrees)->toBe(['2026-10' => 3, '2026-11' => null, '2026-12' => 5])
        ->and($outcome->latestDegree)->toBe(5);
});

it('keeps the latest degree when two follow-ups fall in the same month', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-10-01'), d('2026-10-31')]],
        oneOutcomePlan(),
        [new DegreeRecord(101, d('2026-10-28'), 4, 2), new DegreeRecord(101, d('2026-10-03'), 2, 1)],
    );

    expect($matrix->modules[0]->outcomes[0]->degrees)->toBe(['2026-10' => 4]);
});

it('adds the month of a follow-up held outside the periods instead of losing its degree (no gap filling)', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-10-01'), d('2026-10-31')]],
        oneOutcomePlan(),
        [new DegreeRecord(101, d('2027-01-12'), 4, 3)],
    );

    expect(array_map(fn ($m) => $m->key, $matrix->months))->toBe(['2026-10', '2027-01'])
        ->and($matrix->modules[0]->outcomes[0]->degrees)->toBe(['2026-10' => null, '2027-01' => 4]);
});

it('ignores degrees of IE that are not in the plan (RF-PLA-03)', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-10-01'), d('2026-10-31')]],
        oneOutcomePlan(),
        [new DegreeRecord(999, d('2026-10-10'), 5, 1)],
    );

    expect($matrix->modules[0]->outcomes[0]->degrees)->toBe(['2026-10' => null])
        ->and($matrix->months)->toHaveCount(1);
});

it('marks the planned months of every activity (single month, range, open ends)', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-09-01'), d('2026-12-31')]],
        planTree([[1, 'M', [[1, 'IE', [
            ['Tartea', '2026-10-01', '2026-11-01'],
            ['Hasiera bakarrik', '2026-12-01', null],
            ['Amaiera bakarrik', null, '2026-09-01'],
            ['Hilabeterik gabe', null, null],
        ]]]]]),
        [],
    );

    $activities = $matrix->modules[0]->outcomes[0]->activities;
    expect($activities[0]->planned)->toBe(['2026-09' => false, '2026-10' => true, '2026-11' => true, '2026-12' => false])
        ->and($activities[1]->planned)->toBe(['2026-09' => false, '2026-10' => false, '2026-11' => false, '2026-12' => true])
        ->and($activities[2]->planned)->toBe(['2026-09' => true, '2026-10' => false, '2026-11' => false, '2026-12' => false])
        ->and($activities[3]->planned)->toBe(['2026-09' => false, '2026-10' => false, '2026-11' => false, '2026-12' => false]);
});

it('swaps a reversed planned range instead of dropping it', function () {
    $matrix = (new MatrixBuilder)->build(
        [[d('2026-09-01'), d('2026-11-30')]],
        planTree([[1, 'M', [[1, 'IE', [['Alderantziz', '2026-11-01', '2026-10-01']]]]]]),
        [],
    );

    expect($matrix->modules[0]->outcomes[0]->activities[0]->planned)->toBe(['2026-09' => false, '2026-10' => true, '2026-11' => true]);
});

it('returns no columns without periods and is empty without modules', function () {
    $matrix = (new MatrixBuilder)->build([], new Collection, []);

    expect($matrix->months)->toBe([])
        ->and($matrix->modules)->toBe([])
        ->and($matrix->isEmpty())->toBeTrue()
        ->and($matrix)->toBeInstanceOf(PlanMatrix::class);
});

it('exposes the colour of each degree so it is never shown by colour alone (UX-06)', function (int $degree, ChipVariant $variant) {
    expect(PlanMatrix::degreeVariant($degree))->toBe($variant);
})->with([
    [1, ChipVariant::Bad],
    [2, ChipVariant::Bad],
    [3, ChipVariant::Warn],
    [4, ChipVariant::Good],
    [5, ChipVariant::Good],
]);

it('rejects degrees outside 1–5', function () {
    new DegreeRecord(1, d('2026-10-01'), 6, 1);
})->throws(InvalidArgumentException::class);
