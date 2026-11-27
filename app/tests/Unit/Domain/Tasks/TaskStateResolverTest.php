<?php

use App\Domain\Tasks\Enums\TaskState;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\TaskStateResolver;
use App\Support\Ui\Chippable;
use Carbon\CarbonImmutable;

// 2026-11-25 is a Wednesday; its week ends on Sunday 2026-11-29.

it('classifies a pending task by its due date (RF-TAR-05)', function (string $dueOn, TaskState $expected) {
    $resolver = new TaskStateResolver(soonDays: 2);

    expect($resolver->forDate(CarbonImmutable::parse($dueOn), false, CarbonImmutable::parse('2026-11-25')))->toBe($expected);
})->with([
    'yesterday' => ['2026-11-24', TaskState::Overdue],
    'long ago' => ['2026-01-01', TaskState::Overdue],
    'today' => ['2026-11-25', TaskState::DueSoon],
    'tomorrow' => ['2026-11-26', TaskState::DueSoon],
    'in two days' => ['2026-11-27', TaskState::DueSoon],
    'in three days, same week' => ['2026-11-28', TaskState::ThisWeek],
    'sunday' => ['2026-11-29', TaskState::ThisWeek],
    'next monday' => ['2026-11-30', TaskState::WithMargin],
    'next month' => ['2026-12-25', TaskState::WithMargin],
]);

it('treats a Saturday task due on Monday as due soon', function () {
    $resolver = new TaskStateResolver(soonDays: 2);

    expect($resolver->forDate(CarbonImmutable::parse('2026-11-30'), false, CarbonImmutable::parse('2026-11-28')))->toBe(TaskState::DueSoon);
});

it('reports done tasks as done whatever the date', function () {
    $resolver = new TaskStateResolver(soonDays: 2);

    expect($resolver->forDate(CarbonImmutable::parse('2020-01-01'), true, CarbonImmutable::parse('2026-11-25')))->toBe(TaskState::Done);
});

it('resolves a Task model against the current date by default', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 23:30'));
    $task = new Task(['due_on' => '2026-11-24']);
    $soon = new Task(['due_on' => '2026-11-27']);
    $done = new Task(['due_on' => '2026-11-24']);
    $done->status = TaskStatus::Done;

    $resolver = app(TaskStateResolver::class);

    expect($resolver->resolve($task))->toBe(TaskState::Overdue)
        ->and($resolver->resolve($soon))->toBe(TaskState::DueSoon)
        ->and($resolver->resolve($done))->toBe(TaskState::Done);
});

it('is a chip with icon, text and colour (UX-06)', function (TaskState $state) {
    expect($state)->toBeInstanceOf(Chippable::class)
        ->and($state->chipLabel())->toBe(__('tasks.state.'.$state->value))
        ->and($state->chipIcon())->not->toBe('');
})->with(TaskState::cases());

it('uses a distinct colour and icon for every state', function () {
    $variants = array_map(fn (TaskState $s): string => $s->chipVariant()->value, TaskState::cases());
    $icons = array_map(fn (TaskState $s): string => $s->chipIcon(), TaskState::cases());

    expect(array_unique($variants))->toHaveCount(5)->and(array_unique($icons))->toHaveCount(5);
});
