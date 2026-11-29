<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Actions\CommentReflection;
use App\Domain\Reflections\Actions\SaveReflection;
use App\Domain\Reflections\Exceptions\ReflectionNotEditable;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionData;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\Support\TaskLabel;
use App\Livewire\FollowUps\Panel as FollowUpsPanel;
use App\Livewire\Reflections\Form;
use App\Livewire\Reflections\Latest;
use App\Livewire\Reflections\Panel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| E12 · RF-REF-01…03, RF-SEG-03, RF-DSH-02. Placement 2026-01-01 → 2026-05-31; today 2026-03-15.
*/

const SECRET_DONE = 'Bezeroaren datu-basea migratu dut (TESTU-SEKRETUA-1).';
const SECRET_LEARNED = 'Docker ikasi dut (TESTU-SEKRETUA-2).';
const SECRET_DIFFICULTIES = 'Arduradunarekin gatazka bat (TESTU-SEKRETUA-3).';

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-03-15 10:00'));
    $this->tutor = User::factory()->tutor()->create();
    $this->student = User::factory()->student()->create();
    $this->placement = Placement::factory()->forStudentUser($this->student)->tutoredBy($this->tutor)
        ->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-05-31']);
});

function refData(bool $meeting = false, ?string $done = SECRET_DONE): ReflectionData
{
    return new ReflectionData($done, SECRET_LEARNED, SECRET_DIFFICULTIES, 4, $meeting);
}

function fillReflectionForm(Testable $test, string $meeting = 'no'): Testable
{
    return $test->set('done', SECRET_DONE)->set('learned', SECRET_LEARNED)->set('difficulties', SECRET_DIFFICULTIES)
        ->set('rating', '4')->set('wants_meeting', $meeting);
}

function meetingTasks(Placement $placement)
{
    return Task::query()->where('placement_id', $placement->id)->where('type', TaskType::ReflectionMeeting->value)->get();
}

it('saves a draft, then submits it (RF-REF-02)', function () {
    $test = Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-03']);

    $test->set('done', SECRET_DONE)->call('saveDraft')->assertHasNoErrors()
        ->assertDispatched('announce', message: __('reflections.form.draft_saved'));
    $reflection = StudentReflection::query()->sole();
    expect($reflection->month)->toBe('2026-03')
        ->and($reflection->submitted_at)->toBeNull()
        ->and($reflection->answer('done'))->toBe(SECRET_DONE);

    // Submitting needs every answer and the rating.
    $test->call('submit')->assertHasErrors(['learned', 'difficulties', 'rating']);
    expect($reflection->refresh()->submitted_at)->toBeNull();

    fillReflectionForm($test)->call('submit')->assertHasNoErrors()
        ->assertDispatched('announce', message: __('reflections.form.submitted'));
    $reflection->refresh();
    expect($reflection->isSubmitted())->toBeTrue()
        ->and($reflection->rating)->toBe(4)
        ->and($reflection->wants_meeting)->toBeFalse()
        ->and(StudentReflection::query()->count())->toBe(1);
});

it('keeps a submitted reflection editable until the last day of the month, then read only (RF-REF-03)', function () {
    app(SaveReflection::class)($this->placement, '2026-03', refData(), true, $this->student);

    $this->travelTo(CarbonImmutable::parse('2026-03-31 23:30'));
    $test = Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-03'])
        ->assertSee(__('reflections.form.update'));
    $test->set('done', 'Aldatuta.')->call('submit')->assertHasNoErrors();
    expect(StudentReflection::query()->sole()->answer('done'))->toBe('Aldatuta.');

    // A submitted reflection cannot be emptied again.
    $test->set('learned', '')->call('saveDraft')->assertHasErrors(['learned']);

    $this->travelTo(CarbonImmutable::parse('2026-04-01 08:00'));
    Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-03'])
        ->assertSee(__('reflections.form.read_only'))
        ->assertSee('Aldatuta.')
        ->assertDontSeeHtml('wire:submit="submit"');

    expect(fn () => app(SaveReflection::class)($this->placement, '2026-03', refData(), true, $this->student))
        ->toThrow(ReflectionNotEditable::class);
});

it('opens no month before it starts and leaves unsent past months closed', function () {
    Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-04'])
        ->assertSee(__('reflections.form.not_open_upcoming'))->assertDontSeeHtml('wire:submit="submit"');
    Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-02'])
        ->assertSee(__('reflections.form.not_open_missed'));
    expect(fn () => app(SaveReflection::class)($this->placement, '2026-04', refData(), false, $this->student))
        ->toThrow(ReflectionNotEditable::class);
});

it('enforces one reflection per placement and month (UNIQUE)', function () {
    StudentReflection::factory()->create(['placement_id' => $this->placement->id, 'month' => '2026-03']);

    expect(fn () => StudentReflection::factory()->create(['placement_id' => $this->placement->id, 'month' => '2026-03']))
        ->toThrow(QueryException::class);
});

it('creates one task for the tutor when the student wants to talk (RF-REF-02)', function () {
    $save = app(SaveReflection::class);

    // A draft never creates the task.
    $save($this->placement, '2026-03', refData(meeting: true), false, $this->student);
    expect(meetingTasks($this->placement))->toHaveCount(0);

    $reflection = $save($this->placement, '2026-03', refData(meeting: true), true, $this->student);
    $tasks = meetingTasks($this->placement);
    expect($tasks)->toHaveCount(1);
    $task = $tasks->first();
    expect($task->assignee_id)->toBe($this->tutor->id)
        ->and($task->status)->toBe(TaskStatus::Pending)
        ->and($task->due_on->toDateString())->toBe('2026-03-22')
        ->and($task->sequence)->toBe(3)
        ->and($task->source_id)->toBe($reflection->id);

    app()->setLocale('es');
    expect(TaskLabel::of($task))->toBe('Reflexión de marzo: hablar con el alumno');
    app()->setLocale('eu');
    expect(TaskLabel::of($task))->toBe('Martxoko hausnarketa: ikaslearekin hitz egin');

    // Saving again does not duplicate it; "no" cancels it; "yes" brings it back.
    $save($this->placement, '2026-03', refData(meeting: true), true, $this->student);
    expect(meetingTasks($this->placement))->toHaveCount(1);
    $save($this->placement, '2026-03', refData(meeting: false), true, $this->student);
    expect($task->refresh()->status)->toBe(TaskStatus::Cancelled);
    $save($this->placement, '2026-03', refData(meeting: true), true, $this->student);
    expect($task->refresh()->status)->toBe(TaskStatus::Pending)
        ->and(meetingTasks($this->placement))->toHaveCount(1);

    // It shows up in the tutor's task list.
    $this->actingAs($this->tutor)->get(route('tutor.tasks.index'))->assertOk()->assertSee('Martxoko hausnarketa');
});

it('completes the meeting task when the tutor comments (RF-REF-03, RF-TAR-04)', function () {
    $reflection = app(SaveReflection::class)($this->placement, '2026-03', refData(meeting: true), true, $this->student);

    Livewire::actingAs($this->tutor)->test(Panel::class, ['placement' => $this->placement])
        ->assertSee(SECRET_DONE)
        ->set('comments.'.$reflection->id, 'Astelehenean hitz egingo dugu.')
        ->call('saveComment', $reflection->id)
        ->assertHasNoErrors()
        ->assertDispatched('announce');

    $reflection->refresh();
    expect($reflection->tutor_comment)->toBe('Astelehenean hitz egingo dugu.')
        ->and($reflection->tutor_commented_by)->toBe($this->tutor->id)
        ->and(meetingTasks($this->placement)->first()->status)->toBe(TaskStatus::Done);

    // The student sees the comment with their reflection.
    Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-03'])
        ->assertSee('Astelehenean hitz egingo dugu.');
});

it('never shows drafts to the tutor', function () {
    app(SaveReflection::class)($this->placement, '2026-03', refData(), false, $this->student);

    Livewire::actingAs($this->tutor)->test(Panel::class, ['placement' => $this->placement])
        ->assertDontSee(SECRET_DONE)
        ->assertSee(__('reflections.panel.not_submitted_pending'));
    Livewire::actingAs($this->tutor)->test(Latest::class, ['placementId' => $this->placement->id])
        ->assertDontSee(SECRET_DONE)
        ->assertSee(__('reflections.latest.empty'));
    expect(fn () => app(CommentReflection::class)(StudentReflection::query()->sole(), 'x', $this->tutor))
        ->toThrow(DomainException::class);
});

it('shows the latest submitted reflection next to the follow-up form (RF-SEG-03)', function () {
    StudentReflection::factory()->submitted(CarbonImmutable::parse('2026-01-25'))
        ->create(['placement_id' => $this->placement->id, 'month' => '2026-01', 'answers' => ['done' => 'Urtarrileko lana.']]);
    StudentReflection::factory()->submitted(CarbonImmutable::parse('2026-02-25'))
        ->create(['placement_id' => $this->placement->id, 'month' => '2026-02', 'answers' => ['done' => 'Otsaileko lana.']]);
    StudentReflection::factory()->create(['placement_id' => $this->placement->id, 'month' => '2026-03', 'answers' => ['done' => 'Zirriborroa.']]);

    Livewire::actingAs($this->tutor)->test(FollowUpsPanel::class, ['placement' => $this->placement])
        ->assertDontSeeLivewire('reflections.latest')
        ->call('edit', 1)
        ->assertSeeLivewire('reflections.latest');

    Livewire::actingAs($this->tutor)->test(Latest::class, ['placementId' => $this->placement->id])
        ->assertSee('Otsaileko lana.')
        ->assertSee(__('reflections.latest.title', ['month' => '2026ko otsaila']))
        ->assertDontSee('Urtarrileko lana.')
        ->assertDontSee('Zirriborroa.');
});

it('shows the state of the month on the student home (RF-DSH-02)', function () {
    $this->actingAs($this->student)->get(route('home'))->assertOk()
        ->assertSeeLivewire('reflections.current-month')
        ->assertSee(__('reflections.home.title'))
        ->assertSee(__('reflections.states.pending'))
        ->assertSee(route('student.reflections.edit', ['placement' => $this->placement->id, 'month' => '2026-03']), false);

    app(SaveReflection::class)($this->placement, '2026-03', refData(), false, $this->student);
    $this->actingAs($this->student)->get(route('home'))->assertSee(__('reflections.states.draft'));

    // Near the deadline the RF-TAR-05 state is shown too.
    $this->travelTo(CarbonImmutable::parse('2026-03-30 09:00'));
    $this->actingAs($this->student)->get(route('home'))->assertSee(__('tasks.state.due_soon'));

    $this->travelTo(CarbonImmutable::parse('2026-03-31 09:00'));
    app(SaveReflection::class)($this->placement, '2026-03', refData(), true, $this->student);
    $this->actingAs($this->student)->get(route('home'))
        ->assertSee(__('reflections.states.submitted'))
        ->assertDontSee(__('tasks.state.due_soon'));

    // Outside the placement there is no reflection to write.
    $this->travelTo(CarbonImmutable::parse('2026-07-10 09:00'));
    $this->actingAs($this->student)->get(route('home'))->assertSee(__('reflections.home.none'));
});

it('lists every month with its state for the student', function () {
    StudentReflection::factory()->submitted()->create(['placement_id' => $this->placement->id, 'month' => '2026-01']);

    $this->actingAs($this->student)->get(route('student.reflections.index'))->assertOk()
        ->assertSee('2026ko urtarrila')->assertSee('2026ko maiatza')
        ->assertSee(__('reflections.states.submitted'))
        ->assertSee(__('reflections.states.missed'))
        ->assertSee(__('reflections.states.pending'))
        ->assertSee(__('reflections.states.upcoming'))
        ->assertSee(route('student.reflections.edit', ['placement' => $this->placement->id, 'month' => '2026-01']), false)
        ->assertDontSee(route('student.reflections.edit', ['placement' => $this->placement->id, 'month' => '2026-02']), false);
});

it('keeps the reflection content out of the logs and the activity log (SEC-21)', function () {
    $logged = [];
    Event::listen(MessageLogged::class, function ($e) use (&$logged): void {
        $logged[] = $e->message.' '.json_encode($e->context);
    });

    $test = Livewire::actingAs($this->student)->test(Form::class, ['placement' => $this->placement->id, 'month' => '2026-03']);
    fillReflectionForm($test, 'yes')->call('saveDraft')->call('submit');
    $test->set('done', SECRET_DONE.' bis')->call('submit');
    $reflection = StudentReflection::query()->sole();
    Livewire::actingAs($this->tutor)->test(Panel::class, ['placement' => $this->placement])
        ->set('comments.'.$reflection->id, 'IRUZKIN-SEKRETUA')->call('saveComment', $reflection->id);

    $activities = Activity::query()->get();
    expect($activities->pluck('event')->all())->toContain('reflection_submitted', 'reflection_updated', 'reflection_commented');
    $audit = $activities->map(fn (Activity $a) => $a->description.' '.json_encode($a->properties))->implode("\n").implode("\n", $logged);
    foreach (['TESTU-SEKRETUA', 'IRUZKIN-SEKRETUA'] as $secret) {
        expect($audit)->not->toContain($secret);
    }

    // Never serialised by accident either.
    expect(json_encode($reflection->toArray()))->not->toContain('TESTU-SEKRETUA');
});

it('turns everything off with features.reflections = false (ADR-10)', function () {
    config(['dual.features.reflections' => false]);

    $this->actingAs($this->student)->get(route('student.reflections.index'))->assertNotFound();
    $this->actingAs($this->student)->get(route('student.reflections.edit', ['placement' => $this->placement->id, 'month' => '2026-03']))->assertNotFound();
    $this->actingAs($this->student)->get(route('home'))->assertOk()->assertDontSee(__('reflections.home.title'));
    $this->actingAs($this->tutor)->get(route('placements.show', $this->placement))->assertDontSee('id="placement-tab-reflections"', false);
    Livewire::actingAs($this->tutor)->test(Latest::class, ['placementId' => $this->placement->id])->assertDontSee(__('reflections.latest.title_empty'));
});
