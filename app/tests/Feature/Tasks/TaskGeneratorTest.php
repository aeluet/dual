<?php

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Tasks\Actions\RescheduleTask;
use App\Domain\Tasks\Actions\SyncPlacementTasks;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\TaskRules;
use App\Models\User;
use Carbon\CarbonImmutable;

function datedPlacement(?User $tutor = null, string $start = '2026-01-01', string $end = '2026-05-01'): Placement
{
    $factory = Placement::factory()->state(['starts_on' => $start, 'ends_on' => $end]);

    return ($tutor ? $factory->tutoredBy($tutor) : $factory)->create();
}

function taskOf(Placement $placement, TaskType $type, ?int $sequence = null): Task
{
    return Task::query()->where('placement_id', $placement->id)->where('type', $type->value)
        ->when($sequence !== null, fn ($q) => $q->where('sequence', $sequence))->firstOrFail();
}

it('generates the tasks when the placement becomes complete by assigning the tutor (RF-TAR-01)', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    $placement = datedPlacement();
    expect(Task::query()->count())->toBe(0);

    $tutor = User::factory()->tutor()->create();
    $placement->tutor_id = $tutor->id;
    $placement->save();

    $tasks = Task::query()->where('placement_id', $placement->id)->get();
    expect($tasks->pluck('type')->map->value->sort()->values()->all())->toBe([
        'documents', 'evaluation', 'follow_up', 'follow_up', 'follow_up', 'instructor', 'report', 'send_access',
    ])
        ->and($tasks->pluck('assignee_id')->unique()->all())->toBe([$tutor->id])
        ->and($tasks->every(fn (Task $t) => $t->status === TaskStatus::Pending))->toBeTrue()
        ->and(taskOf($placement, TaskType::FollowUp, 2)->due_on->toDateString())->toBe('2026-03-02');
});

it('does not generate the plan task in phase 1 but does when planning is on (A-3)', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    $off = datedPlacement(User::factory()->tutor()->create());
    config(['dual.features.planning' => true]);
    app()->forgetInstance(TaskRules::class);
    $on = datedPlacement(User::factory()->tutor()->create());

    expect(Task::query()->where('placement_id', $off->id)->where('type', 'plan')->exists())->toBeFalse()
        ->and(Task::query()->where('placement_id', $on->id)->where('type', 'plan')->exists())->toBeTrue();
});

it('creates the 3 follow-ups linked to their tasks (A-10)', function () {
    $placement = datedPlacement(User::factory()->tutor()->create());

    $followUps = FollowUp::query()->where('placement_id', $placement->id)->orderBy('sequence')->get();
    expect($followUps->pluck('sequence')->all())->toBe([1, 2, 3]);
    foreach ($followUps as $followUp) {
        expect($followUp->task_id)->toBe(taskOf($placement, TaskType::FollowUp, $followUp->sequence)->id);
    }
});

it('is idempotent when the event fires again', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    $tutor = User::factory()->tutor()->create();
    $placement = datedPlacement($tutor);

    PlacementBecameComplete::dispatch($placement);
    app(SyncPlacementTasks::class)($placement);

    // incomplete → complete again
    $placement->tutor_id = null;
    $placement->save();
    $placement->tutor_id = $tutor->id;
    $placement->save();

    expect(Task::query()->where('placement_id', $placement->id)->count())->toBe(8)
        ->and(FollowUp::query()->where('placement_id', $placement->id)->count())->toBe(3);
});

it('recalculates pending tasks when the dates change, except moved or done ones (A-6)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = datedPlacement($tutor);

    app(RescheduleTask::class)(taskOf($placement, TaskType::FollowUp, 1), CarbonImmutable::parse('2026-02-10'), $tutor);
    PlacementInstructor::factory()->create(['placement_id' => $placement->id]); // closes the instructor task
    $doneDue = taskOf($placement, TaskType::Instructor)->due_on->toDateString();

    $placement->update(['starts_on' => '2026-02-01', 'ends_on' => '2026-06-01']);

    expect(taskOf($placement, TaskType::FollowUp, 1)->due_on->toDateString())->toBe('2026-02-10')
        ->and(taskOf($placement, TaskType::FollowUp, 1)->due_on_overridden)->toBeTrue()
        ->and(taskOf($placement, TaskType::FollowUp, 2)->due_on->toDateString())->toBe('2026-04-02')
        ->and(taskOf($placement, TaskType::Evaluation)->due_on->toDateString())->toBe('2026-05-17')
        ->and(taskOf($placement, TaskType::Instructor)->status)->toBe(TaskStatus::Done)
        ->and(taskOf($placement, TaskType::Instructor)->due_on->toDateString())->toBe($doneDue);
});

it('re-arms the reminder when a pending task changes date', function () {
    $placement = datedPlacement(User::factory()->tutor()->create());
    $task = taskOf($placement, TaskType::Evaluation);
    $task->reminder_sent_at = now();
    $task->save();

    $placement->update(['ends_on' => '2026-06-01']);

    expect($task->fresh()->reminder_sent_at)->toBeNull();
});

it('reassigns the pending tasks when the tutor changes', function () {
    $placement = datedPlacement(User::factory()->tutor()->create());
    $other = User::factory()->tutor()->create();

    $placement->tutor_id = $other->id;
    $placement->save();

    expect(Task::query()->where('placement_id', $placement->id)->pending()->pluck('assignee_id')->unique()->all())->toBe([$other->id]);
});

it('closes tasks from domain events (RF-TAR-04)', function () {
    $placement = datedPlacement(User::factory()->tutor()->create());

    PlacementInstructor::factory()->create(['placement_id' => $placement->id]);
    expect(taskOf($placement, TaskType::Instructor)->status)->toBe(TaskStatus::Done)
        ->and(taskOf($placement, TaskType::Instructor)->source_type)->not->toBeNull();

    $followUp = FollowUp::query()->where('placement_id', $placement->id)->where('sequence', 2)->firstOrFail();
    $followUp->status = FollowUpStatus::Closed;
    $followUp->save();
    expect(taskOf($placement, TaskType::FollowUp, 2)->status)->toBe(TaskStatus::Done)
        ->and(taskOf($placement, TaskType::FollowUp, 1)->status)->toBe(TaskStatus::Pending);

    $followUp->status = FollowUpStatus::Open;
    $followUp->save();
    expect(taskOf($placement, TaskType::FollowUp, 2)->status)->toBe(TaskStatus::Pending);

    TaskActionCompleted::dispatch($placement, TaskType::Evaluation);
    expect(taskOf($placement, TaskType::Evaluation)->status)->toBe(TaskStatus::Done);
});

it('closes at generation the tasks whose action already happened', function () {
    $placement = datedPlacement();
    PlacementInstructor::factory()->create(['placement_id' => $placement->id]);

    $placement->tutor_id = User::factory()->tutor()->create()->id;
    $placement->save();

    expect(taskOf($placement, TaskType::Instructor)->status)->toBe(TaskStatus::Done)
        ->and(taskOf($placement, TaskType::Documents)->status)->toBe(TaskStatus::Pending);
});

it('only lets the tutor move pending follow-ups', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = datedPlacement($tutor);

    app(RescheduleTask::class)(taskOf($placement, TaskType::Evaluation), CarbonImmutable::parse('2026-04-01'), $tutor);
})->throws(DomainException::class);
