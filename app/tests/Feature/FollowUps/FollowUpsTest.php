<?php

use App\Domain\FollowUps\Actions\CloseFollowUp;
use App\Domain\FollowUps\Actions\InstructorOnDate;
use App\Domain\FollowUps\Actions\OpenFollowUp;
use App\Domain\FollowUps\Actions\ReopenFollowUp;
use App\Domain\FollowUps\Actions\SaveFollowUp;
use App\Domain\FollowUps\Enums\FollowUpAttendee;
use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Enums\FollowUpType;
use App\Domain\FollowUps\Exceptions\FollowUpIsClosed;
use App\Domain\FollowUps\Exceptions\InvalidFollowUpSequence;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Support\FollowUpData;
use App\Domain\Placements\Actions\ChangeInstructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\InstructorData;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Livewire\FollowUps\Panel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

function followUpPlacement(?User $tutor = null): Placement
{
    return Placement::factory()->tutoredBy($tutor ?? User::factory()->tutor()->create())
        ->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-05-01']);
}

function followUpOf(Placement $placement, int $sequence): FollowUp
{
    return FollowUp::query()->where('placement_id', $placement->id)->where('sequence', $sequence)->firstOrFail();
}

function followUpTask(Placement $placement, int $sequence): Task
{
    return Task::query()->where('placement_id', $placement->id)->where('type', 'follow_up')->where('sequence', $sequence)->firstOrFail();
}

function followUpData(string $heldOn = '2026-02-01', array $overrides = []): FollowUpData
{
    return new FollowUpData(...array_merge([
        'heldOn' => CarbonImmutable::parse($heldOn),
        'type' => FollowUpType::Presential,
        'attendees' => [FollowUpAttendee::Student, FollowUpAttendee::Instructor],
        'observations' => 'Ondo doa.',
        'incidents' => null,
        'agreements' => 'Hurrengo bilera martxoan.',
        'hasIncident' => false,
    ], $overrides));
}

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-02-10 10:00')));

it('never allows a 4th follow-up (RF-SEG-01: range + UNIQUE)', function () {
    $placement = followUpPlacement();
    expect(FollowUp::query()->where('placement_id', $placement->id)->count())->toBe(3);

    expect(fn () => app(OpenFollowUp::class)($placement, 4))->toThrow(InvalidFollowUpSequence::class)
        ->and(fn () => FollowUp::query()->create(['placement_id' => $placement->id, 'sequence' => 4]))->toThrow(InvalidFollowUpSequence::class)
        ->and(fn () => FollowUp::query()->create(['placement_id' => $placement->id, 'sequence' => 0]))->toThrow(InvalidFollowUpSequence::class)
        ->and(fn () => FollowUp::query()->insert(['placement_id' => $placement->id, 'sequence' => 2, 'status' => 'open']))->toThrow(QueryException::class);

    expect(FollowUp::query()->where('placement_id', $placement->id)->count())->toBe(3);
});

it('creates the follow-up when the form is opened if the generator did not (A-10)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create(['starts_on' => null]); // incomplete: no tasks
    expect(FollowUp::query()->where('placement_id', $placement->id)->count())->toBe(0);

    $followUp = app(OpenFollowUp::class)($placement, 2);
    expect($followUp->sequence)->toBe(2)->and($followUp->task_id)->toBeNull()
        ->and(app(OpenFollowUp::class)($placement, 2)->id)->toBe($followUp->id);
});

it('stores the instructor in force on the follow-up date (RF-INS-03)', function () {
    $placement = followUpPlacement();
    $change = app(ChangeInstructor::class);
    $first = $change($placement, new InstructorData('Miren', 'Lehena'), null, CarbonImmutable::parse('2026-01-05'))->instructor_id;
    $second = $change($placement, new InstructorData('Jon', 'Bigarrena'), null, CarbonImmutable::parse('2026-03-01'))->instructor_id;

    $resolve = app(InstructorOnDate::class);
    expect($resolve($placement, CarbonImmutable::parse('2026-01-02')))->toBe($first) // before the history: first one
        ->and($resolve($placement, CarbonImmutable::parse('2026-02-28')))->toBe($first)
        ->and($resolve($placement, CarbonImmutable::parse('2026-03-01')))->toBe($second)
        ->and($resolve($placement, CarbonImmutable::parse('2026-04-20')))->toBe($second);

    $save = app(SaveFollowUp::class);
    $one = $save(followUpOf($placement, 1), followUpData('2026-02-01'));
    $three = $save(followUpOf($placement, 3), followUpData('2026-04-10'));
    expect($one->instructor_id)->toBe($first)->and($three->instructor_id)->toBe($second);
});

it('closes the follow-up and its task, freezes it, and reopens it with history (RF-SEG-05, RF-TAR-04)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);
    $followUp = app(SaveFollowUp::class)(followUpOf($placement, 1), followUpData());

    app(CloseFollowUp::class)($followUp, $tutor);
    $followUp->refresh();
    expect($followUp->status)->toBe(FollowUpStatus::Closed)
        ->and($followUp->closed_at)->not->toBeNull()
        ->and(followUpTask($placement, 1)->status)->toBe(TaskStatus::Done)
        ->and(followUpTask($placement, 2)->status)->toBe(TaskStatus::Pending);

    // Closed: not editable through the action nor directly on the model.
    expect(fn () => app(SaveFollowUp::class)($followUp, followUpData()))->toThrow(FollowUpIsClosed::class);
    $followUp->observations = 'Aldatuta';
    expect(fn () => $followUp->save())->toThrow(FollowUpIsClosed::class);
    $followUp->refresh();

    app(ReopenFollowUp::class)($followUp, $tutor);
    expect($followUp->refresh()->status)->toBe(FollowUpStatus::Open)
        ->and($followUp->closed_at)->toBeNull()
        ->and(followUpTask($placement, 1)->status)->toBe(TaskStatus::Pending);

    $events = Activity::query()->where('subject_type', FollowUp::class)->where('subject_id', $followUp->id)
        ->whereIn('event', ['follow_up_closed', 'follow_up_reopened'])->orderBy('id')->get();
    expect($events->pluck('event')->all())->toBe(['follow_up_closed', 'follow_up_reopened'])
        ->and($events->last()->causer_id)->toBe($tutor->id);
});

it('does not close a follow-up without date and type', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);

    expect(fn () => app(CloseFollowUp::class)(followUpOf($placement, 1), $tutor))->toThrow(DomainException::class);
});

it('keeps and replaces the extra json content (P-1)', function () {
    $placement = followUpPlacement();
    $followUp = followUpOf($placement, 1);
    $followUp->extra = ['legacy' => 'x'];
    $followUp->save();

    $saved = app(SaveFollowUp::class)($followUp, followUpData(overrides: ['extra' => ['goals' => ' Helburuak ', 'empty' => '']]));
    $extra = (array) $saved->refresh()->extra;
    ksort($extra); // MySQL reorders JSON object keys
    expect($extra)->toBe(['goals' => 'Helburuak', 'legacy' => 'x']);
});

it('lets the tutor fill in, save and close a follow-up from the file tab (E9)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);
    app(ChangeInstructor::class)($placement, new InstructorData('Miren', 'Instruktorea'), null, CarbonImmutable::parse('2026-01-05'));

    $component = Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->assertSee(__('tasks.labels.follow_up', ['n' => 1, 'total' => 3]))
        ->assertSee(__('tasks.labels.follow_up', ['n' => 3, 'total' => 3]))
        ->assertDontSee(__('follow_ups.outcomes.title'))
        ->call('edit', 1)
        ->set('held_on', '2026-02-05')
        ->assertSee(__('follow_ups.panel.instructor_on_date', ['name' => 'Miren Instruktorea']))
        ->set('type', 'video_call')
        ->set('attendees', ['student'])
        ->set('observations', 'Lehen bilera')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('announce');

    $followUp = followUpOf($placement, 1);
    expect($followUp->type)->toBe(FollowUpType::VideoCall)
        ->and($followUp->status)->toBe(FollowUpStatus::Open)
        ->and($followUp->instructor?->full_name)->toBe('Miren Instruktorea');

    // An incident needs its text; the closing date cannot be in the future.
    $component->set('has_incident', true)->call('askClose')->assertHasErrors('incidents')
        ->set('incidents', 'Ordutegi arazoak')->set('held_on', '2026-03-01')->call('askClose')->assertHasErrors('held_on')
        ->set('held_on', '2026-02-05')->call('askClose')->assertHasNoErrors()->assertDispatched('dialog-open', id: 'close-follow-up')
        ->call('close')
        ->assertDispatched('dialog-close', id: 'close-follow-up')
        ->assertSet('editing', null)
        ->assertSee(__('follow_ups.panel.reopen'));

    expect($followUp->refresh()->status)->toBe(FollowUpStatus::Closed)
        ->and($followUp->has_incident)->toBeTrue()
        ->and(followUpTask($placement, 1)->status)->toBe(TaskStatus::Done);

    // A closed one cannot be opened for editing.
    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])->call('edit', 1)->assertForbidden();

    $component->call('askReopen', 1)->assertDispatched('dialog-open', id: 'reopen-follow-up')
        ->call('reopen')
        ->assertSee(__('follow_ups.events.follow_up_reopened'));
    expect($followUp->refresh()->status)->toBe(FollowUpStatus::Open);
});

it('requires date and type to close from the form', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 2)
        ->call('askClose')
        ->assertHasErrors(['held_on', 'type'])
        ->assertNotDispatched('dialog-open');
});

it('shows the IE + degree block only with features.planning (A-3)', function () {
    config(['dual.features.planning' => true]);
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->assertSee(__('follow_ups.outcomes.title'));
});

it('renders the P-1 extra fields from config and stores them in extra', function () {
    config(['dual.follow_ups.extra_fields' => [1 => ['goals'], 2 => [], 3 => []]]);
    app('translator')->addLines(['follow_ups.extra.goals' => 'Helburuak'], app()->getLocale());
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);

    Livewire::actingAs($tutor)->test(Panel::class, ['placement' => $placement])
        ->call('edit', 1)
        ->assertSee('Helburuak')
        ->set('extra.goals', 'Lortu beharrekoak')
        ->set('extra.hack', 'no')
        ->call('save')
        ->assertHasNoErrors();

    expect(followUpOf($placement, 1)->extra)->toBe(['goals' => 'Lortu beharrekoak']);
});

it('shows the follow-ups tab content to the own tutor only (C-10)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = followUpPlacement($tutor);
    $admin = User::factory()->admin()->create();

    $this->actingAs($tutor)->get(route('placements.show', $placement))->assertOk()
        ->assertSee(__('follow_ups.panel.title'))->assertSee(__('follow_ups.panel.fill'));
    $this->actingAs($admin)->get(route('placements.show', $placement))->assertOk()
        ->assertDontSee(__('follow_ups.panel.intro'));
});
