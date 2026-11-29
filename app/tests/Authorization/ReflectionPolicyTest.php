<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Livewire\Reflections\CurrentMonth;
use App\Livewire\Reflections\Form;
use App\Livewire\Reflections\Latest;
use App\Livewire\Reflections\Panel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| Spec §3 "Reflexión mensual": admin — (C-10) · own tutor: read (submitted) + comment ·
| student: write their own, only while the month is open (RF-REF-03).
| Placement 2026-01-01 → 2026-05-31, today 2026-03-15: '2026-03' is open, '2026-02' is closed.
| Dataset [role, ability, own?, submitted?, month, allowed] + the screens (200/403/404).
*/

const REF_OPEN = '2026-03';
const REF_CLOSED = '2026-02';

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-03-15 10:00'));
});

function refActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
        'admin_tutor' => tap(User::factory()->admin()->create(), fn (User $u) => $u->assignRole('tutor')),
    };
}

function refPlacement(User $actor, string $role, bool $own): Placement
{
    $dates = ['starts_on' => '2026-01-01', 'ends_on' => '2026-05-31'];
    if (! $own || $role === 'admin') {
        return Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create($dates);
    }

    return match ($role) {
        'tutor', 'admin_tutor' => Placement::factory()->tutoredBy($actor)->create($dates),
        'student' => Placement::factory()->forStudentUser($actor)->tutoredBy(User::factory()->tutor()->create())->create($dates),
    };
}

function refReflection(Placement $placement, string $month, bool $submitted): StudentReflection
{
    $factory = StudentReflection::factory()->state(['placement_id' => $placement->id, 'month' => $month]);

    return ($submitted ? $factory->submitted(CarbonImmutable::parse($month.'-20 10:00')) : $factory)->create();
}

it('applies the §3 matrix to reflections', function (string $role, string $ability, bool $own, bool $submitted, string $month, bool $allowed) {
    $user = refActor($role);
    $placement = refPlacement($user, $role, $own);

    $result = match ($ability) {
        'viewAny' => $user->can('viewAny', [StudentReflection::class, $placement]),
        'create' => $user->can('create', [StudentReflection::class, $placement, $month]),
        default => $user->can($ability, refReflection($placement, $month, $submitted)),
    };

    expect($result)->toBe($allowed);
})->with([
    // list (file tab, RF-SEG-03 box): own tutor and own student
    ['tutor', 'viewAny', true, false, REF_OPEN, true],
    ['tutor', 'viewAny', false, false, REF_OPEN, false],
    ['student', 'viewAny', true, false, REF_OPEN, true],
    ['student', 'viewAny', false, false, REF_OPEN, false],
    ['admin', 'viewAny', false, false, REF_OPEN, false],
    ['admin_tutor', 'viewAny', true, false, REF_OPEN, true],
    // view: the student always; the tutor only once submitted (drafts are private)
    ['student', 'view', true, false, REF_OPEN, true],
    ['student', 'view', true, true, REF_CLOSED, true],
    ['student', 'view', false, true, REF_OPEN, false],
    ['tutor', 'view', true, true, REF_OPEN, true],
    ['tutor', 'view', true, false, REF_OPEN, false],
    ['tutor', 'view', false, true, REF_OPEN, false],
    ['admin', 'view', false, true, REF_OPEN, false],
    // write: own student, only during the month (RF-REF-03)
    ['student', 'create', true, false, REF_OPEN, true],
    ['student', 'create', true, false, REF_CLOSED, false],
    ['student', 'create', true, false, '2026-04', false],
    ['student', 'create', true, false, '2026-07', false],
    ['student', 'create', false, false, REF_OPEN, false],
    ['tutor', 'create', true, false, REF_OPEN, false],
    ['admin', 'create', false, false, REF_OPEN, false],
    ['student', 'update', true, false, REF_OPEN, true],
    ['student', 'update', true, true, REF_OPEN, true],
    ['student', 'update', true, true, REF_CLOSED, false],
    ['student', 'update', true, false, REF_CLOSED, false],
    ['student', 'update', false, false, REF_OPEN, false],
    ['tutor', 'update', true, true, REF_OPEN, false],
    ['admin', 'update', false, true, REF_OPEN, false],
    // comment: own tutor on a submitted reflection, also after the month
    ['tutor', 'comment', true, true, REF_OPEN, true],
    ['tutor', 'comment', true, true, REF_CLOSED, true],
    ['tutor', 'comment', true, false, REF_OPEN, false],
    ['tutor', 'comment', false, true, REF_OPEN, false],
    ['student', 'comment', true, true, REF_OPEN, false],
    ['admin', 'comment', false, true, REF_OPEN, false],
    ['admin_tutor', 'comment', true, true, REF_OPEN, true],
    // never deleted by hand
    ['student', 'delete', true, false, REF_OPEN, false],
    ['tutor', 'delete', true, true, REF_OPEN, false],
]);

it('protects the student reflection pages', function (string $role, bool $own, string $page, int $status) {
    $user = refActor($role);
    $placement = refPlacement($user, $role, $own);

    $url = $page === 'index'
        ? route('student.reflections.index')
        : route('student.reflections.edit', ['placement' => $placement->id, 'month' => $page]);

    $this->actingAs($user)->get($url)->assertStatus($status);
})->with([
    ['student', true, 'index', 200],
    ['tutor', true, 'index', 403],
    ['admin', false, 'index', 403],
    ['student', true, REF_OPEN, 200],
    ['student', true, REF_CLOSED, 200],      // read only
    ['student', true, '2026-08', 404],       // outside the placement
    ['student', false, REF_OPEN, 404],       // B7: someone else's placement does not exist
    ['tutor', true, REF_OPEN, 403],          // role:student
    ['admin', false, REF_OPEN, 403],
]);

it('lets only the own tutor and student mount the reflections panel (C-10)', function (string $role, bool $own, bool $allowed) {
    $user = refActor($role);
    $placement = refPlacement($user, $role, $own);

    $test = Livewire::actingAs($user)->test(Panel::class, ['placement' => $placement]);
    $allowed ? $test->assertOk() : $test->assertForbidden();
})->with([
    ['tutor', true, true],
    ['tutor', false, false],
    ['student', true, true],
    ['student', false, false],
    ['admin', false, false],
]);

it('shows the latest reflection box only to the own tutor (RF-SEG-03)', function (string $role, bool $own, string $outcome) {
    $user = refActor($role);
    $placement = refPlacement($user, $role, $own);

    $test = fn () => Livewire::actingAs($user)->test(Latest::class, ['placementId' => $placement->id]);
    match ($outcome) {
        'ok' => $test()->assertOk(),
        'forbidden' => $test()->assertForbidden(),
        'not_found' => expect($test)->toThrow(ModelNotFoundException::class),
    };
})->with([
    ['tutor', true, 'ok'],
    ['tutor', false, 'not_found'],   // not visible: visibleTo()
    ['admin', false, 'forbidden'],   // visible, but C-10
]);

it('refuses a student writing after the last day of the month (travelTo)', function (string $method) {
    $student = refActor('student');
    $placement = refPlacement($student, 'student', true);

    $test = Livewire::actingAs($student)->test(Form::class, ['placement' => $placement->id, 'month' => REF_OPEN])
        ->set('done', 'a')->set('learned', 'b')->set('difficulties', 'c')->set('rating', '4');

    $this->travelTo(CarbonImmutable::parse('2026-04-01 00:00:01'));
    $test->call($method)->assertForbidden();

    expect(StudentReflection::query()->count())->toBe(0);
})->with(['saveDraft', 'submit']);

it('refuses comments from anyone but the own tutor, and on drafts', function (string $role, bool $submitted, int $status) {
    $owner = refActor('tutor');
    $student = refActor('student');
    $placement = Placement::factory()->forStudentUser($student)->tutoredBy($owner)
        ->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-05-31']);
    $reflection = refReflection($placement, REF_CLOSED, $submitted);
    $actor = $role === 'tutor' ? $owner : $student;

    Livewire::actingAs($actor)->test(Panel::class, ['placement' => $placement])
        ->set('comments.'.$reflection->id, 'Ondo.')
        ->call('saveComment', $reflection->id)
        ->assertStatus($status);
})->with([
    ['tutor', true, 200],
    ['tutor', false, 403],
    ['student', true, 403],
]);

it('stops a former tutor from commenting once the placement is reassigned', function () {
    $owner = refActor('tutor');
    $placement = refPlacement($owner, 'tutor', true);
    $reflection = refReflection($placement, REF_CLOSED, true);

    $test = Livewire::actingAs($owner)->test(Panel::class, ['placement' => $placement]);
    $placement->tutor_id = User::factory()->tutor()->create()->id;
    $placement->save();

    expect(fn () => $test->call('saveComment', $reflection->id))->toThrow(ModelNotFoundException::class);
});

it('hides the reflections tab from the admin in the file (C-10)', function () {
    $tutor = refActor('tutor');
    $student = refActor('student');
    $placement = Placement::factory()->forStudentUser($student)->tutoredBy($tutor)->create();

    $this->actingAs(refActor('admin'))->get(route('placements.show', $placement))
        ->assertOk()->assertDontSee('id="placement-tab-reflections"', false)->assertDontSeeLivewire('reflections.panel');
    $this->actingAs($tutor)->get(route('placements.show', $placement))
        ->assertOk()->assertSee('id="placement-tab-reflections"', false)->assertSeeLivewire('reflections.panel');
    $this->actingAs($student)->get(route('placements.show', $placement))
        ->assertOk()->assertSee('id="placement-tab-reflections"', false)->assertSeeLivewire('reflections.panel');
});

it('does not let the admin mount the home indicator of a student', function () {
    $admin = refActor('admin');
    $placement = refPlacement($admin, 'admin', false);

    Livewire::actingAs($admin)->test(CurrentMonth::class, ['placement' => $placement])->assertForbidden();
});
