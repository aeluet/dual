<?php

use App\Domain\Catalog\Enums\TutorCycleOrigin;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\TutorCycle;
use App\Domain\Placements\Actions\AddTutorCycle;
use App\Domain\Placements\Actions\AssignTutor;
use App\Domain\Placements\Actions\BulkAssignTutor;
use App\Domain\Placements\Actions\ComputeTutorWorkload;
use App\Domain\Placements\Actions\RemoveTutorCycle;
use App\Domain\Placements\Actions\SuggestTutors;
use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Exceptions\CycleStillInUse;
use App\Domain\Placements\Exceptions\NotATutor;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Notifications\StudentsAssigned;
use App\Domain\Placements\Notifications\StudentsReassigned;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

it('assigns a tutor: history row, tutor_id, auto cycle and one email', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->create();

    $change = app(AssignTutor::class)($placement, $tutor, $this->admin);

    expect($change->changed)->toBeTrue()
        ->and($placement->fresh()->tutor_id)->toBe($tutor->id)
        ->and(PlacementTutor::query()->where('placement_id', $placement->id)->whereNull('to_date')->value('user_id'))->toBe($tutor->id)
        ->and(TutorCycle::query()->where('user_id', $tutor->id)->where('cycle_id', $placement->cycle_id)->value('origin'))->toBe(TutorCycleOrigin::Auto);

    Notification::assertSentTo($tutor, StudentsAssigned::class, fn (StudentsAssigned $n) => $n->count === 1);
    Notification::assertCount(1);
});

it('fires PlacementBecameComplete when the tutor completes the file (§8.1)', function () {
    Event::fake([PlacementBecameComplete::class]);
    $placement = Placement::factory()->create();
    expect($placement->fresh()->completed_at)->toBeNull();

    app(AssignTutor::class)($placement, User::factory()->tutor()->create(), $this->admin);

    Event::assertDispatched(PlacementBecameComplete::class, fn (PlacementBecameComplete $e) => $e->placement->is($placement));
    expect($placement->fresh()->completed_at)->not->toBeNull();
});

it('changes the tutor: closes the history, moves pending tasks and notifies both (RF-TUT-04)', function () {
    $old = User::factory()->tutor()->create();
    $new = User::factory()->tutor()->create();
    $placement = Placement::factory()->create();
    app(AssignTutor::class)($placement, $old, $this->admin);
    Notification::fake();

    $pending = Task::factory()->create(['placement_id' => $placement->id, 'assignee_id' => $old->id, 'type' => TaskType::Instructor]);
    $done = Task::factory()->create(['placement_id' => $placement->id, 'assignee_id' => $old->id, 'type' => TaskType::Documents]);
    $done->status = TaskStatus::Done;
    $done->save();

    // E8 already generated the placement's tasks when it became complete: all pending ones move.
    $pendingCount = Task::query()->where('placement_id', $placement->id)->where('status', TaskStatus::Pending)->count();

    CarbonImmutable::setTestNow('2026-12-01');
    $change = app(AssignTutor::class)($placement->fresh(), $new, $this->admin);
    CarbonImmutable::setTestNow();

    expect($change->previousTutorId)->toBe($old->id)
        ->and($change->movedTasks)->toBe($pendingCount)
        ->and(Task::query()->where('placement_id', $placement->id)->where('status', TaskStatus::Pending)->where('assignee_id', $old->id)->count())->toBe(0)
        ->and($pending->fresh()->assignee_id)->toBe($new->id)
        ->and($done->fresh()->assignee_id)->toBe($old->id)
        ->and(PlacementTutor::query()->where('placement_id', $placement->id)->count())->toBe(2)
        ->and(PlacementTutor::query()->where('user_id', $old->id)->value('to_date')?->toDateString())->toBe('2026-12-01')
        // the old tutor no longer has students of that cycle → auto cycle removed
        ->and(TutorCycle::query()->where('user_id', $old->id)->exists())->toBeFalse();

    Notification::assertSentTo($new, StudentsAssigned::class);
    Notification::assertSentTo($old, StudentsReassigned::class);
});

it('does nothing when the tutor is the same', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->create();
    app(AssignTutor::class)($placement, $tutor, $this->admin);
    Notification::fake();

    $change = app(AssignTutor::class)($placement->fresh(), $tutor, $this->admin);

    expect($change->changed)->toBeFalse()
        ->and(PlacementTutor::query()->where('placement_id', $placement->id)->count())->toBe(1);
    Notification::assertNothingSent();
});

it('refuses users without the tutor role', function () {
    app(AssignTutor::class)(Placement::factory()->create(), User::factory()->student()->create(), $this->admin);
})->throws(NotATutor::class);

it('bulk-assigns 20 placements and sends ONE email (E6 acceptance)', function () {
    $tutor = User::factory()->tutor()->create();
    $placements = Placement::factory()->count(20)->create();

    $changes = app(BulkAssignTutor::class)($placements, $tutor, $this->admin);

    expect(collect($changes)->where('changed', true))->toHaveCount(20)
        ->and(Placement::query()->where('tutor_id', $tutor->id)->count())->toBe(20);
    Notification::assertSentTo($tutor, StudentsAssigned::class, fn (StudentsAssigned $n) => $n->count === 20);
    Notification::assertCount(1);
});

it('bulk-reassigns and tells each previous tutor once', function () {
    $a = User::factory()->tutor()->create();
    $b = User::factory()->tutor()->create();
    $new = User::factory()->tutor()->create();
    $placements = collect([
        ...Placement::factory()->count(2)->tutoredBy($a)->create(),
        ...Placement::factory()->count(3)->tutoredBy($b)->create(),
    ]);

    app(BulkAssignTutor::class)($placements, $new, $this->admin);

    Notification::assertSentTo($a, StudentsReassigned::class, fn ($n) => $n->count === 2);
    Notification::assertSentTo($b, StudentsReassigned::class, fn ($n) => $n->count === 3);
    Notification::assertSentTo($new, StudentsAssigned::class, fn ($n) => $n->count === 5);
    Notification::assertCount(3);
});

it('manages manual cycles and protects cycles in use (RF-TUT-05)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->create();
    app(AssignTutor::class)($placement, $tutor, $this->admin);
    $cycle = Cycle::query()->findOrFail($placement->cycle_id);
    $other = Cycle::factory()->create();

    app(AddTutorCycle::class)($tutor, $other);
    expect(TutorCycle::query()->where('user_id', $tutor->id)->where('cycle_id', $other->id)->value('origin'))->toBe(TutorCycleOrigin::Manual);

    app(RemoveTutorCycle::class)($tutor, $other);
    expect(TutorCycle::query()->where('user_id', $tutor->id)->where('cycle_id', $other->id)->exists())->toBeFalse();

    expect(fn () => app(RemoveTutorCycle::class)($tutor, $cycle))->toThrow(CycleStillInUse::class);
});

it('keeps a manual cycle when the tutor loses the students of that cycle', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->create();
    app(AssignTutor::class)($placement, $tutor, $this->admin);
    app(AddTutorCycle::class)($tutor, Cycle::query()->findOrFail($placement->cycle_id));

    app(AssignTutor::class)($placement->fresh(), User::factory()->tutor()->create(), $this->admin);

    expect(TutorCycle::query()->where('user_id', $tutor->id)->value('origin'))->toBe(TutorCycleOrigin::Manual);
});

it('computes the workload of each tutor for the current year (RF-TUT-02)', function () {
    $a = User::factory()->tutor()->create();
    $b = User::factory()->tutor()->create();
    Placement::factory()->count(3)->tutoredBy($a)->create();
    Placement::factory()->tutoredBy($b)->create(['withdrawn_on' => now()]);

    $loads = app(ComputeTutorWorkload::class)();

    expect($loads[$a->id])->toBe(3)->and($loads)->not->toHaveKey($b->id);
});

it('suggests tutors of the same company first, then of the same cycle (RF-TUT-03)', function () {
    $company = Company::factory()->create();
    $cycle = Cycle::factory()->create();
    $byCompany = User::factory()->tutor()->create();
    $byCycle = User::factory()->tutor()->create();
    Placement::factory()->tutoredBy($byCompany)->create(['company_id' => $company->id]);
    Placement::factory()->count(2)->tutoredBy($byCycle)->create(['cycle_id' => $cycle->id]);

    $target = Placement::factory()->create(['company_id' => $company->id, 'cycle_id' => $cycle->id]);
    $suggestions = app(SuggestTutors::class)([$target]);

    expect(array_column($suggestions, 'tutor_id'))->toBe([$byCompany->id, $byCycle->id])
        ->and($suggestions[0]['reason'])->toBe('company')
        ->and($target->fresh()->tutor_id)->toBeNull();
});
