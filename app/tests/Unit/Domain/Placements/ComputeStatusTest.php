<?php

use App\Domain\Placements\Actions\ComputeStatus;
use App\Domain\Placements\Enums\PlacementStatus as S;
use App\Domain\Placements\Support\StatusFacts;
use Carbon\CarbonImmutable;

function facts(?string $start, ?string $end, array $flags = []): StatusFacts
{
    return new StatusFacts(
        startsOn: $start ? CarbonImmutable::parse($start) : null,
        endsOn: $end ? CarbonImmutable::parse($end) : null,
        withdrawn: $flags['withdrawn'] ?? false,
        planActive: $flags['plan'] ?? false,
        evaluationCompleted: $flags['evaluated'] ?? false,
        evaluationClosed: $flags['closed'] ?? false,
    );
}

// Priority (A-4): baja > cerrado > pendiente_inicio > evaluacion_pendiente > plan_pendiente > en_curso
it('computes the status with the A-4 priority table (planning enabled)', function (StatusFacts $facts, S $expected) {
    $compute = new ComputeStatus(planningEnabled: true, evaluationPendingDays: 15);

    expect($compute($facts, CarbonImmutable::parse('2026-11-27')))->toBe($expected);
})->with([
    'withdrawn beats everything' => [facts('2026-09-01', '2027-06-30', ['withdrawn' => true, 'closed' => true]), S::Withdrawn],
    'withdrawn before start' => [facts('2027-01-01', '2027-06-30', ['withdrawn' => true]), S::Withdrawn],
    'closed evaluation' => [facts('2026-09-01', '2026-12-01', ['closed' => true, 'evaluated' => true]), S::Closed],
    'not started yet' => [facts('2026-12-01', '2027-06-30'), S::PendingStart],
    'no start date' => [facts(null, null), S::PendingStart],
    'not started beats near end' => [facts('2026-11-28', '2026-12-05'), S::PendingStart],
    'starts today counts as started' => [facts('2026-11-27', '2027-06-30', ['plan' => true]), S::InProgress],
    'near end without evaluation' => [facts('2026-09-01', '2026-12-10'), S::EvaluationPending],
    'exactly 15 days to end' => [facts('2026-09-01', '2026-12-12', ['plan' => true]), S::EvaluationPending],
    '16 days to end' => [facts('2026-09-01', '2026-12-13', ['plan' => true]), S::InProgress],
    'already ended without evaluation' => [facts('2026-01-01', '2026-06-30', ['plan' => true]), S::EvaluationPending],
    'near end beats missing plan' => [facts('2026-09-01', '2026-12-01'), S::EvaluationPending],
    'started without plan' => [facts('2026-09-01', '2027-06-30'), S::PlanPending],
    'started with active plan' => [facts('2026-09-01', '2027-06-30', ['plan' => true]), S::InProgress],
    'completed evaluation near end falls through' => [facts('2026-09-01', '2026-12-01', ['plan' => true, 'evaluated' => true]), S::InProgress],
    'started without end date' => [facts('2026-09-01', null, ['plan' => true]), S::InProgress],
]);

it('skips plan_pendiente when planning is disabled (A-3)', function () {
    $compute = new ComputeStatus(planningEnabled: false, evaluationPendingDays: 15);
    $today = CarbonImmutable::parse('2026-11-27');

    expect($compute(facts('2026-09-01', '2027-06-30'), $today))->toBe(S::InProgress)
        ->and($compute(facts('2026-12-01', '2027-06-30'), $today))->toBe(S::PendingStart)
        ->and($compute(facts('2026-09-01', '2026-12-01'), $today))->toBe(S::EvaluationPending);
});

it('reads its defaults from config/dual.php', function () {
    config(['dual.features.planning' => false, 'dual.evaluation_pending_days' => 30]);
    $compute = app(ComputeStatus::class);

    expect($compute(facts('2026-09-01', '2026-12-20'), CarbonImmutable::parse('2026-11-27')))->toBe(S::EvaluationPending);
});
