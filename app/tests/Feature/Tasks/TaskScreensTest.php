<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Tasks\AdminOverview;
use App\Livewire\Tasks\MyTasks;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

function screenPlacement(User $tutor, string $firstName): Placement
{
    return Placement::factory()->tutoredBy($tutor)
        ->for(Student::factory()->state(['first_name' => $firstName, 'last_name_1' => 'Proba', 'last_name_2' => null]))
        ->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-05-01']);
}

it('lists my pending tasks grouped by state, never other tutors\' (RF-TAR-05)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-01-07 09:00'));
    $tutor = User::factory()->tutor()->create();
    screenPlacement($tutor, 'Ane');
    screenPlacement(User::factory()->tutor()->create(), 'Beñat');

    Livewire::actingAs($tutor)->test(MyTasks::class)
        ->assertSee('Proba, Ane')
        ->assertDontSee('Beñat')
        ->assertSee(__('tasks.state.overdue'))      // send_access/documents 2025-12-25
        ->assertSee(__('tasks.state.due_soon'))     // instructor 2026-01-08
        ->assertSee(__('tasks.state.with_margin'))
        ->assertSee(__('tasks.labels.follow_up', ['n' => 2, 'total' => 3]))
        ->assertDontSee(__('tasks.state.done'));
});

it('lets the tutor move a follow-up date within the placement (RF-TAR-03, A-6)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = screenPlacement($tutor, 'Ane');
    $task = Task::query()->where('placement_id', $placement->id)->where('type', 'follow_up')->where('sequence', 2)->firstOrFail();

    Livewire::actingAs($tutor)->test(MyTasks::class)
        ->call('editDate', $task->id)
        ->assertDispatched('dialog-open', id: 'reschedule-task')
        ->set('newDate', '2026-07-01')
        ->call('reschedule')
        ->assertHasErrors('newDate')
        ->set('newDate', '2026-03-15')
        ->call('reschedule')
        ->assertHasNoErrors()
        ->assertDispatched('announce');

    $task->refresh();
    expect($task->due_on->toDateString())->toBe('2026-03-15')->and($task->due_on_overridden)->toBeTrue();
});

it('does not let a tutor move another tutor\'s task', function () {
    $tutor = User::factory()->tutor()->create();
    $foreign = screenPlacement(User::factory()->tutor()->create(), 'Beñat');
    $task = Task::query()->where('placement_id', $foreign->id)->where('type', 'follow_up')->firstOrFail();

    expect(fn () => Livewire::actingAs($tutor)->test(MyTasks::class)->call('editDate', $task->id))
        ->toThrow(ModelNotFoundException::class);
});

it('shows the admin incomplete placements and tasks overdue > 7 days by tutor (RF-TAR-08, A-5)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-01-10 09:00'));
    $iker = User::factory()->tutor()->create(['name' => 'Iker Tutorea']);
    $nerea = User::factory()->tutor()->create(['name' => 'Nerea Tutorea']);
    screenPlacement($iker, 'Ane');
    screenPlacement($nerea, 'Beñat');
    Placement::factory()->for(Student::factory()->state(['first_name' => 'Jon', 'last_name_1' => 'Tutorgabe', 'last_name_2' => null]))->create();

    $admin = User::factory()->admin()->create();
    Livewire::actingAs($admin)->test(AdminOverview::class)
        ->assertSee('Tutorgabe, Jon')
        ->assertSee(__('placements.missing.tutor'))
        ->assertSee('Iker Tutorea')
        ->assertSee('Nerea Tutorea')
        ->assertSee(TaskType::SendAccess->label())       // due 2025-12-25: 16 days late
        ->assertDontSee(TaskType::Instructor->label());  // due 2026-01-08: only 2 days late
});

it('restricts the task screens by role', function () {
    $tutor = User::factory()->tutor()->create();
    Livewire::actingAs($tutor)->test(AdminOverview::class)->assertForbidden();
    Livewire::actingAs(User::factory()->student()->create())->test(MyTasks::class)->assertForbidden();
});
