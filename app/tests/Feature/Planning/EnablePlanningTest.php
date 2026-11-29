<?php

use App\Domain\Placements\Actions\ComputeStatus;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Actions\EnablePlanning;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\TaskRules;
use App\Models\User;
use Carbon\CarbonImmutable;

/*
| A-3 / ADR-0019: switching features.planning on in a running year creates the plan task on
| the running placements (idempotent) and moves them to plan_pendiente until the plan is active.
*/

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-10 10:00')));

function phaseOnePlacement(array $state = []): Placement
{
    return Placement::factory()->tutoredBy(User::factory()->tutor()->create())
        ->create(array_merge(['starts_on' => '2026-09-01', 'ends_on' => '2027-05-31'], $state));
}

function switchPlanning(bool $on): void
{
    config(['dual.features.planning' => $on]);
    app()->forgetInstance(TaskRules::class);
    app()->forgetInstance(ComputeStatus::class);
}

it('creates the plan task on running placements and re-derives their status, idempotently', function () {
    switchPlanning(false);
    $running = phaseOnePlacement();
    $future = phaseOnePlacement(['starts_on' => '2027-01-10']);
    $withdrawn = phaseOnePlacement(['withdrawn_on' => '2026-10-01']);
    $planTasks = fn (Placement $p) => Task::query()->where('placement_id', $p->id)->where('type', 'plan')->count();
    expect($planTasks($running))->toBe(0)->and($running->fresh()->status)->toBe(PlacementStatus::InProgress);

    switchPlanning(true);
    $this->artisan('dual:enable-planning', ['--dry-run' => true])->assertSuccessful();
    expect($planTasks($running))->toBe(0);

    $this->artisan('dual:enable-planning')->assertSuccessful();
    expect($planTasks($running))->toBe(1)
        ->and($planTasks($future))->toBe(1)
        ->and($planTasks($withdrawn))->toBe(0)
        ->and($running->fresh()->status)->toBe(PlacementStatus::PlanPending)
        ->and($future->fresh()->status)->toBe(PlacementStatus::PendingStart);

    $again = app(EnablePlanning::class)();
    expect($again['tasks'])->toBe(0)->and($planTasks($running))->toBe(1);
});

it('closes the new plan task straight away when the plan is already active', function () {
    switchPlanning(false);
    $placement = phaseOnePlacement();
    IndividualPlan::factory()->active()->create(['placement_id' => $placement->id]);

    switchPlanning(true);
    app(EnablePlanning::class)();

    $task = Task::query()->where('placement_id', $placement->id)->where('type', 'plan')->firstOrFail();
    expect($task->status)->toBe(TaskStatus::Done)
        ->and($placement->fresh()->status)->toBe(PlacementStatus::InProgress);
});

it('does nothing while the flag is off', function () {
    switchPlanning(false);
    $placement = phaseOnePlacement();

    expect(app(EnablePlanning::class)())->toBe(['placements' => 0, 'tasks' => 0, 'statuses' => 0]);
    $this->artisan('dual:enable-planning')->assertSuccessful();
    expect(Task::query()->where('placement_id', $placement->id)->where('type', 'plan')->exists())->toBeFalse();
});

it('generates the plan task for new placements with the flag on (TaskRules, SyncPlacementTasks)', function () {
    switchPlanning(true);
    $placement = phaseOnePlacement();

    expect(Task::query()->where('placement_id', $placement->id)->where('type', 'plan')->value('due_on'))->not->toBeNull()
        ->and($placement->fresh()->status)->toBe(PlacementStatus::PlanPending);
});
