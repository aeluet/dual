<?php

use App\Domain\Placements\Models\Placement;
use App\Livewire\Admin\Tutors\Assign;
use App\Livewire\Placements\Create;
use App\Livewire\Placements\Details;
use App\Livewire\Placements\History;
use App\Livewire\Placements\Index;
use App\Livewire\Placements\InstructorPanel;
use App\Livewire\Placements\TutorPanel;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| E5/E6 · spec §3 matrix on the real screens (routes + Livewire actions): role × action ×
| own/other → allowed. "own" = the actor tutors the placement / is its student.
*/

function e5Actor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

function e5Placement(User $actor, string $role, bool $own): Placement
{
    if (! $own || $role === 'admin') {
        return Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create();
    }

    return match ($role) {
        'tutor' => Placement::factory()->tutoredBy($actor)->create(),
        'student' => Placement::factory()->forStudentUser($actor)->create(),
    };
}

beforeEach(fn () => Notification::fake());

it('protects the placement file page', function (string $role, bool $own, int $status) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, $own);

    $this->actingAs($user)->get(route('placements.show', $placement))->assertStatus($status);
})->with([
    ['admin', false, 200],
    ['tutor', true, 200],
    ['tutor', false, 404],   // B7: not visible = does not exist
    ['student', true, 200],
    ['student', false, 404],
]);

it('shows each tab only to whom §3 allows (C-10)', function (string $role, bool $own, array $visible, array $hidden) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, $own);

    $response = $this->actingAs($user)->get(route('placements.show', $placement))->assertOk();
    foreach ($visible as $tab) {
        $response->assertSee('id="placement-tab-'.$tab.'"', false);
    }
    foreach ($hidden as $tab) {
        $response->assertDontSee('id="placement-tab-'.$tab.'"', false);
    }
})->with([
    'admin: administrative only' => ['admin', false, ['data', 'documents', 'history'], ['follow_ups', 'plan', 'reflections', 'evaluation']],
    // E11 + E12 + E13: planning, reflections and evaluation are on by default. The plan: own tutor (edit), student (read only).
    'own tutor' => ['tutor', true, ['data', 'plan', 'follow_ups', 'reflections', 'evaluation', 'documents', 'history'], []],
    'student' => ['student', true, ['data', 'plan', 'reflections', 'documents'], ['follow_ups', 'evaluation', 'history']],
]);

it('shows the planning/evaluation tabs only when their phase flag is on (ADR-10)', function () {
    config(['dual.features.planning' => true, 'dual.features.reflections' => true, 'dual.features.evaluation' => true]);
    $tutor = e5Actor('tutor');
    $placement = e5Placement($tutor, 'tutor', true);

    $this->actingAs($tutor)->get(route('placements.show', $placement))
        ->assertSee('id="placement-tab-plan"', false)
        ->assertSee('id="placement-tab-reflections"', false)
        ->assertSee('id="placement-tab-evaluation"', false);

    $admin = e5Actor('admin');
    $this->actingAs($admin)->get(route('placements.show', $placement))
        ->assertDontSee('id="placement-tab-plan"', false)
        ->assertDontSee('id="placement-tab-evaluation"', false);
});

it('embeds the student-access button and the documents panel in the file (E7/E8)', function () {
    $tutor = e5Actor('tutor');
    $placement = e5Placement($tutor, 'tutor', true);

    $this->actingAs($tutor)->get(route('placements.show', $placement))
        ->assertSeeLivewire('student-access.button')
        ->assertSeeLivewire('documents.panel');
});

it('protects the list, the manual creation and the tutor screens', function (string $role, string $route, int $status) {
    $this->actingAs(e5Actor($role))->get(route($route))->assertStatus($status);
})->with([
    ['admin', 'placements.index', 200],
    ['tutor', 'placements.index', 200],
    ['student', 'placements.index', 403],   // RF-LST-04
    ['admin', 'admin.placements.create', 200],
    ['tutor', 'admin.placements.create', 403],
    ['student', 'admin.placements.create', 403],
    ['admin', 'admin.tutors.index', 200],
    ['tutor', 'admin.tutors.index', 403],
    ['admin', 'admin.tutors.assign', 200],
    ['tutor', 'admin.tutors.assign', 403],
]);

it('protects the tutor cycles screen', function () {
    $tutor = User::factory()->tutor()->create();
    $this->actingAs(e5Actor('admin'))->get(route('admin.tutors.cycles', $tutor))->assertOk();
    $this->actingAs($tutor)->get(route('admin.tutors.cycles', $tutor))->assertForbidden();
});

it('applies the matrix to the Datos tab actions', function (string $role, bool $own, bool $canEdit) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, $own);
    $this->actingAs($user);

    if (! $own && $role !== 'admin') {
        Livewire::test(Details::class, ['placement' => $placement])->assertForbidden();

        return;
    }

    $component = Livewire::test(Details::class, ['placement' => $placement])->call('edit');
    $canEdit ? $component->assertOk()->assertSet('editing', true) : $component->assertForbidden();
})->with([
    ['admin', false, true],
    ['tutor', true, true],
    ['tutor', false, false],
    ['student', true, false],
    ['student', false, false],
]);

it('lets only the admin change the modality (§3)', function (string $role) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, true);
    $this->actingAs($user);

    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')
        ->set('file.modality', 'orokorra')
        ->call('save')
        ->assertHasNoErrors();

    expect($placement->fresh()->modality->value)->toBe($role === 'admin' ? 'orokorra' : 'intentsiboa');
})->with(['admin', 'tutor']);

it('lets only admin and own tutor edit the student email', function () {
    $tutor = e5Actor('tutor');
    $placement = e5Placement($tutor, 'tutor', true);

    $this->actingAs($tutor);
    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')->set('student.email', 'nuevo@example.com')->call('save')->assertHasNoErrors();

    expect($placement->student->fresh()->email)->toBe('nuevo@example.com');
});

it('applies the matrix to the instructor actions', function (string $role, bool $own, bool $allowed) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, $own);
    $this->actingAs($user);

    if (! $own && $role !== 'admin') {
        Livewire::test(InstructorPanel::class, ['placement' => $placement])->assertForbidden();

        return;
    }

    $component = Livewire::test(InstructorPanel::class, ['placement' => $placement])->call('open', 'change');
    $allowed ? $component->assertOk() : $component->assertForbidden();
})->with([
    ['admin', false, true],
    ['tutor', true, true],
    ['tutor', false, false],
    ['student', true, false],
]);

it('lets only the admin assign tutors from the file', function (string $role, bool $own, bool $allowed) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, $own);
    $other = User::factory()->tutor()->create();
    $this->actingAs($user);

    $component = Livewire::test(TutorPanel::class, ['placement' => $placement])->set('tutorId', (string) $other->id)->call('assign');
    $allowed ? $component->assertOk() : $component->assertForbidden();
    expect($placement->fresh()->tutor_id === $other->id)->toBe($allowed);
})->with([
    ['admin', false, true],
    ['tutor', true, false],
    ['student', true, false],
]);

it('shows the history to admin and own tutor only', function (string $role, bool $own, bool $allowed) {
    $user = e5Actor($role);
    $placement = e5Placement($user, $role, $own);
    $this->actingAs($user);

    $component = Livewire::test(History::class, ['placement' => $placement]);
    $allowed ? $component->assertOk() : $component->assertForbidden();
})->with([
    ['admin', false, true],
    ['tutor', true, true],
    ['tutor', false, false],
    ['student', true, false],
]);

it('forbids the manual creation and bulk assignment components to non-admins', function (string $component) {
    $this->actingAs(e5Actor('tutor'));
    Livewire::test($component)->assertForbidden();
})->with(['create' => [Create::class], 'assign' => [Assign::class]]);

it('forbids the list component and the export to students and the export to tutors', function () {
    $this->actingAs(e5Actor('student'));
    Livewire::test(Index::class)->assertForbidden();

    $this->actingAs(e5Actor('tutor'));
    Livewire::test(Index::class)->assertOk()->call('export')->assertForbidden();
});
