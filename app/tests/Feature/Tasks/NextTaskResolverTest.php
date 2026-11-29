<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;
use App\Domain\Tasks\NextTaskResolver;
use App\Domain\Tasks\Support\NextTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

function nextTaskPlacements(int $count): array
{
    $tutor = User::factory()->tutor()->create();

    return collect(range(1, $count))->map(fn () => Placement::factory()->tutoredBy($tutor)
        ->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-05-01']))->all();
}

it('returns the earliest pending task of a placement', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    [$placement] = nextTaskPlacements(1);
    $resolver = app(NextTaskResolver::class);

    // send_access and documents are both due 2025-12-25: send_access has the lower id
    expect($resolver->forPlacement($placement)?->type)->toBe(TaskType::SendAccess);

    PlacementInstructor::factory()->create(['placement_id' => $placement->id]);
    TaskActionCompleted::dispatch($placement, TaskType::SendAccess);
    TaskActionCompleted::dispatch($placement, TaskType::Documents);

    expect($resolver->forPlacement($placement)?->type)->toBe(TaskType::FollowUp)
        ->and($resolver->forPlacement($placement)?->sequence)->toBe(1);
});

it('adds sortable next_task_* columns to a list query with a single SQL statement', function () {
    $placements = nextTaskPlacements(5);
    $empty = Placement::factory()->create(); // no tutor → no tasks
    $admin = User::factory()->admin()->create();
    $resolver = app(NextTaskResolver::class);
    $admin->isAdmin(); // load the roles first: only the list query is measured

    DB::enableQueryLog();
    $rows = $resolver->addToQuery(Placement::visibleTo($admin))->orderBy('next_task_due_on')->get();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $next = $rows->mapWithKeys(fn (Placement $p) => [$p->id => NextTaskResolver::fromAttributes($p)]);

    expect($queries)->toBe(1)
        ->and($next[$empty->id])->toBeNull()
        ->and($next[$placements[0]->id])->toBeInstanceOf(NextTask::class)
        ->and($next[$placements[0]->id]->type)->toBe(TaskType::SendAccess)
        ->and($next[$placements[0]->id]->dueOn->toDateString())->toBe('2025-12-25')
        ->and($next[$placements[0]->id]->label())->toBe(TaskType::SendAccess->label());
});

it('preloads a collection with one extra query', function () {
    nextTaskPlacements(4);
    $admin = User::factory()->admin()->create();
    $placements = Placement::visibleTo($admin)->get();

    DB::enableQueryLog();
    app(NextTaskResolver::class)->preload($placements);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBe(1)
        ->and($placements->every(fn (Placement $p) => $p->getRelation('nextTask')?->type === TaskType::SendAccess))->toBeTrue();
});

it('renders the next-task partial with its state chip', function () {
    $this->travelTo(CarbonImmutable::parse('2026-01-30'));
    $next = new NextTask(1, TaskType::FollowUp, 1, CarbonImmutable::parse('2026-01-31'));

    $html = view('tasks.partials.next-task', ['next' => $next])->render();

    expect($html)->toContain(__('tasks.labels.follow_up', ['n' => 1, 'total' => 3]))
        ->toContain(__('tasks.state.due_soon'))
        ->and(view('tasks.partials.next-task', ['next' => null])->render())->toContain(__('tasks.next.none'));
});
