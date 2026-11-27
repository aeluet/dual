<?php

use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Support\TaskBlueprint;
use App\Domain\Tasks\TaskRules;
use Carbon\CarbonImmutable;

/**
 * @param  list<TaskBlueprint>  $blueprints
 * @return array<string, string> "type#sequence" => Y-m-d
 */
function blueprintMap(array $blueprints): array
{
    $map = [];
    foreach ($blueprints as $b) {
        $map[$b->type->value.($b->sequence !== null ? '#'.$b->sequence : '')] = $b->dueOn->toDateString();
    }

    return $map;
}

function defaultTaskRules(): array
{
    return [
        'instructor' => ['from' => 'start', 'days' => 7],
        'documents' => ['from' => 'start', 'days' => -7],
        'plan' => ['from' => 'start', 'days' => 15],
        'follow_ups' => ['strategy' => 'evenly_spaced', 'count' => 3],
        'evaluation' => ['from' => 'end', 'days' => -15],
    ];
}

it('builds the initial tasks from the configured rules (RF-TAR-02)', function () {
    $blueprints = (new TaskRules(defaultTaskRules(), planning: true))
        ->blueprints(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-05-01'));

    expect(blueprintMap($blueprints))->toBe([
        'send_access' => '2025-12-25',
        'documents' => '2025-12-25',
        'instructor' => '2026-01-08',
        'plan' => '2026-01-16',
        'follow_up#1' => '2026-01-31',
        'follow_up#2' => '2026-03-02',
        'follow_up#3' => '2026-04-01',
        'evaluation' => '2026-04-16',
        'report' => '2026-05-01',
    ]);
});

it('does not generate the plan task while planning is off (A-3)', function () {
    $types = array_map(
        fn (TaskBlueprint $b): TaskType => $b->type,
        (new TaskRules(defaultTaskRules(), planning: false))->blueprints(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-05-01')),
    );

    expect($types)->not->toContain(TaskType::Plan)
        ->and($types)->toContain(TaskType::FollowUp, TaskType::Evaluation, TaskType::SendAccess, TaskType::Report);
});

it('spreads the follow-ups evenly between start and end (RF-TAR-03)', function (string $start, string $end, array $expected) {
    $followUps = array_values(array_filter(
        (new TaskRules(defaultTaskRules(), planning: false))->blueprints(CarbonImmutable::parse($start), CarbonImmutable::parse($end)),
        fn (TaskBlueprint $b): bool => $b->type === TaskType::FollowUp,
    ));

    expect(array_map(fn (TaskBlueprint $b): string => $b->dueOn->toDateString(), $followUps))->toBe($expected)
        ->and(array_map(fn (TaskBlueprint $b): ?int => $b->sequence, $followUps))->toBe([1, 2, 3]);
})->with([
    'four months' => ['2026-01-01', '2026-05-01', ['2026-01-31', '2026-03-02', '2026-04-01']],
    'eight days' => ['2026-01-01', '2026-01-09', ['2026-01-03', '2026-01-05', '2026-01-07']],
    'same day' => ['2026-01-01', '2026-01-01', ['2026-01-01', '2026-01-01', '2026-01-01']],
    'end before start is clamped' => ['2026-02-01', '2026-01-01', ['2026-02-01', '2026-02-01', '2026-02-01']],
]);

it('honours a different follow-up count and deadline offsets', function () {
    $rules = [
        'instructor' => ['from' => 'end', 'days' => -1],
        'follow_ups' => ['strategy' => 'evenly_spaced', 'count' => 1],
    ];

    $map = blueprintMap((new TaskRules($rules, planning: false))->blueprints(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-11')));

    expect($map['instructor'])->toBe('2026-01-10')
        ->and($map['follow_up#1'])->toBe('2026-01-06')
        ->and($map)->not->toHaveKey('follow_up#2');
});

it('reads config(dual.tasks) and config(dual.features.planning) by default', function () {
    config(['dual.features.planning' => false, 'dual.tasks.instructor' => ['from' => 'start', 'days' => 3]]);

    $map = blueprintMap(app(TaskRules::class)->blueprints(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-05-01')));

    expect($map['instructor'])->toBe('2026-01-04')->and($map)->not->toHaveKey('plan');
});

it('rejects an unknown rule anchor', function () {
    (new TaskRules(['instructor' => ['from' => 'tomorrow', 'days' => 1]], planning: false))
        ->blueprints(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-05-01'));
})->throws(InvalidArgumentException::class);
