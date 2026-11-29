<?php

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Enums\ReflectionState;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionData;
use App\Domain\Reflections\Support\ReflectionMonths;
use Carbon\CarbonImmutable;

function rmPlacement(string $starts = '2026-01-15', string $ends = '2026-05-10', PlacementStatus $status = PlacementStatus::InProgress): Placement
{
    return (new Placement)->forceFill(['starts_on' => $starts, 'ends_on' => $ends, 'status' => $status]);
}

it('lists one month per calendar month touched by the placement (RF-REF-01)', function () {
    expect(ReflectionMonths::forPlacement(rmPlacement()))->toBe(['2026-01', '2026-02', '2026-03', '2026-04', '2026-05'])
        ->and(ReflectionMonths::between(CarbonImmutable::parse('2026-09-30'), CarbonImmutable::parse('2027-01-01')))->toBe(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01'])
        ->and(ReflectionMonths::between(CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31')))->toBe(['2026-03'])
        ->and(ReflectionMonths::forPlacement((new Placement)->forceFill(['starts_on' => null, 'ends_on' => null])))->toBe([]);
});

it('ends the month on its last day, also in February and leap years', function () {
    expect(ReflectionMonths::deadline('2026-02')->toDateString())->toBe('2026-02-28')
        ->and(ReflectionMonths::deadline('2028-02')->toDateString())->toBe('2028-02-29')
        ->and(ReflectionMonths::deadline('2026-04')->toDateString())->toBe('2026-04-30')
        ->and(ReflectionMonths::deadline('2026-12')->toDateString())->toBe('2026-12-31');
});

it('is editable only during its own month and inside the placement (RF-REF-03)', function (string $month, string $now, bool $editable) {
    expect(ReflectionMonths::isEditable(rmPlacement(), $month, CarbonImmutable::parse($now)))->toBe($editable);
})->with([
    'first day of the month' => ['2026-03', '2026-03-01 00:00:00', true],
    'last day, last minute' => ['2026-03', '2026-03-31 23:59:59', true],
    'next day' => ['2026-03', '2026-04-01 00:00:00', false],
    'before the month' => ['2026-03', '2026-02-28 23:59:59', false],
    'first month, before starts_on' => ['2026-01', '2026-01-02', true],
    'outside the placement' => ['2026-06', '2026-06-10', false],
    'malformed month' => ['2026-3', '2026-03-10', false],
]);

it('closes every month of a withdrawn placement', function () {
    expect(ReflectionMonths::isEditable(rmPlacement(status: PlacementStatus::Withdrawn), '2026-03', CarbonImmutable::parse('2026-03-10')))->toBeFalse();
});

it('computes the state of a month (RF-DSH-02)', function () {
    $now = CarbonImmutable::parse('2026-03-10');
    $draft = new StudentReflection(['month' => '2026-03']);
    $submitted = (new StudentReflection(['month' => '2026-02']))->forceFill(['submitted_at' => '2026-02-20 10:00:00']);

    expect(ReflectionMonths::state('2026-03', null, $now))->toBe(ReflectionState::Pending)
        ->and(ReflectionMonths::state('2026-03', $draft, $now))->toBe(ReflectionState::Draft)
        ->and(ReflectionMonths::state('2026-02', $submitted, $now))->toBe(ReflectionState::Submitted)
        ->and(ReflectionMonths::state('2026-02', null, $now))->toBe(ReflectionState::Missed)
        ->and(ReflectionMonths::state('2026-02', new StudentReflection(['month' => '2026-02']), $now))->toBe(ReflectionState::Missed)
        ->and(ReflectionMonths::state('2026-04', null, $now))->toBe(ReflectionState::Upcoming);
});

it('labels months in both languages', function () {
    app()->setLocale('eu');
    expect(ReflectionMonths::label('2026-11'))->toBe('2026ko azaroa');
    app()->setLocale('es');
    expect(ReflectionMonths::label('2026-11'))->toBe('noviembre de 2026');
});

it('requires the three answers and a 1-5 rating to submit (RF-REF-02)', function () {
    expect((new ReflectionData('a', 'b', 'c', 3, false))->isComplete())->toBeTrue()
        ->and((new ReflectionData('a', '  ', 'c', 3, false))->isComplete())->toBeFalse()
        ->and((new ReflectionData('a', 'b', 'c', null, false))->isComplete())->toBeFalse()
        ->and((new ReflectionData('a', 'b', 'c', 6, false))->isComplete())->toBeFalse()
        ->and((new ReflectionData(' a ', null, '', 2, true))->answers())->toBe(['done' => 'a', 'learned' => null, 'difficulties' => null]);
});
