<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Actions\ActivatePlan;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanTemplate;
use App\Livewire\Planning\Editor;
use App\Livewire\Planning\PlanTab;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Tests\Support\Planning;

/*
| Spec §3 "Plan individual": own tutor ✅ create/edit · student ver (solo lectura, active only,
| RF-PLA-07) · admin — (C-10). Dataset [role, ability, own?, active?, allowed] + HTTP/Livewire.
*/

function planActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
        'admin_tutor' => tap(User::factory()->admin()->create(), fn (User $u) => $u->assignRole('tutor')),
    };
}

function planPlacementFor(User $actor, string $role, bool $own): Placement
{
    if (! $own) {
        return Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create();
    }

    return match ($role) {
        'tutor', 'admin_tutor' => Placement::factory()->tutoredBy($actor)->create(),
        'student' => Placement::factory()->forStudentUser($actor)->tutoredBy(User::factory()->tutor()->create())->create(),
        default => Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create(),
    };
}

it('applies the §3 matrix to the individual plan', function (string $role, string $ability, bool $own, bool $active, bool $allowed) {
    $user = planActor($role);
    $placement = planPlacementFor($user, $role, $own);

    if (in_array($ability, ['viewAny', 'create'], true)) {
        $result = $user->can($ability, [IndividualPlan::class, $placement]);
    } else {
        $factory = IndividualPlan::factory();
        $plan = ($active ? $factory->active() : $factory)->create(['placement_id' => $placement->id]);
        $result = $user->can($ability, $plan);
    }

    expect($result)->toBe($allowed);
})->with([
    // Plan tab
    ['tutor', 'viewAny', true, false, true],
    ['tutor', 'viewAny', false, false, false],
    ['student', 'viewAny', true, false, true],
    ['student', 'viewAny', false, false, false],
    ['admin', 'viewAny', false, false, false],
    ['admin_tutor', 'viewAny', false, false, false],
    // view: student only once active
    ['tutor', 'view', true, false, true],
    ['tutor', 'view', true, true, true],
    ['tutor', 'view', false, true, false],
    ['student', 'view', true, true, true],
    ['student', 'view', true, false, false],
    ['student', 'view', false, true, false],
    ['admin', 'view', false, true, false],
    // create / update / activate: own tutor only
    ['tutor', 'create', true, false, true],
    ['tutor', 'create', false, false, false],
    ['student', 'create', true, false, false],
    ['admin', 'create', false, false, false],
    ['admin_tutor', 'create', true, false, true],
    ['admin_tutor', 'create', false, false, false],
    ['tutor', 'update', true, true, true],
    ['tutor', 'update', false, false, false],
    ['student', 'update', true, true, false],
    ['admin', 'update', false, true, false],
    ['tutor', 'activate', true, false, true],
    ['tutor', 'activate', true, true, false],
    ['tutor', 'activate', false, false, false],
    ['student', 'activate', true, false, false],
    ['admin', 'activate', false, false, false],
    // never deleted
    ['tutor', 'delete', true, false, false],
    ['admin', 'delete', false, false, false],
]);

it('keeps templates personal (RF-PLA-06)', function (string $role, bool $owner, bool $allowed) {
    $user = planActor($role);
    $template = PlanTemplate::factory()->create(['owner_id' => $owner ? $user->id : User::factory()->tutor()->create()->id]);

    expect($user->can('use', $template))->toBe($allowed)
        ->and($user->can('delete', $template))->toBe($allowed);
})->with([
    ['tutor', true, true],
    ['tutor', false, false],
    ['admin', false, false],
    ['student', false, false],
]);

it('protects the editor page', function (string $role, bool $own, int $status) {
    $user = planActor($role);
    $placement = planPlacementFor($user, $role, $own);

    $this->actingAs($user)->get(route('tutor.plan.edit', $placement))->assertStatus($status);
})->with([
    ['tutor', true, 200],
    ['tutor', false, 404],    // not visible = does not exist (ADR-0017)
    ['admin', false, 403],    // tutor area (role:tutor) — C-10
    ['admin_tutor', false, 403], // sees the placement as admin, but it is not their student
    ['student', true, 403],
]);

it('refuses every editor action to a tutor who is not the current tutor', function () {
    ['cycle' => $cycle] = Planning::catalogue(1, 1);
    $tutor = Planning::tutorOf($cycle);
    $placement = Planning::placement($tutor, $cycle);
    $component = Livewire::actingAs($tutor)->test(Editor::class, ['placement' => $placement]);

    // The tutor changes: the open component must not keep working on the placement.
    $placement->tutor_id = Planning::tutorOf($cycle)->id;
    $placement->save();

    expect(fn () => $component->call('saveModules'))->toThrow(ModelNotFoundException::class);
});

it('forbids the Plan tab to the admin (C-10) and to other students', function () {
    $admin = planActor('admin');
    $placement = Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create();

    Livewire::actingAs($admin)->test(PlanTab::class, ['placement' => $placement])->assertForbidden();
    Livewire::actingAs(planActor('student'))->test(PlanTab::class, ['placement' => $placement])->assertForbidden();

    $this->actingAs($admin)->get(route('placements.show', ['placement' => $placement, 'tab' => 'plan']))
        ->assertOk()
        ->assertDontSee('id="placement-tab-plan"', false);
});

it('shows the student the active plan read only, and nothing while it is a draft (RF-PLA-07)', function () {
    ['cycle' => $cycle] = Planning::catalogue(1, 2);
    $tutor = Planning::tutorOf($cycle);
    $studentUser = User::factory()->student()->create();
    $placement = Placement::factory()->forStudentUser($studentUser)->tutoredBy($tutor)->create(['cycle_id' => $cycle->id]);
    $plan = Planning::plan($placement, $tutor, active: false);

    Livewire::actingAs($studentUser)->test(PlanTab::class, ['placement' => $placement])
        ->assertSee(__('plan.tab.student_empty'))
        ->assertDontSee('IE testua 1.1');

    app(ActivatePlan::class)($plan, $tutor);

    Livewire::actingAs($studentUser)->test(PlanTab::class, ['placement' => $placement])
        ->assertSee('IE testua 1.1')
        ->assertSeeHtml('data-plan-matrix')
        ->assertDontSee(route('tutor.plan.edit', $placement))
        ->assertDontSeeHtml('data-coverage-warning');

    // Deep link from the student home opens the Plan tab.
    $this->actingAs($studentUser)->get(route('placements.show', ['placement' => $placement, 'tab' => 'plan']))
        ->assertOk()
        ->assertSee('id="placement-tab-plan" aria-controls="placement-panel-plan"'."\n".'                    aria-selected="true"', false);
    $this->actingAs($studentUser)->get(route('home'))->assertSee(__('plan.student_home.link'));
});
