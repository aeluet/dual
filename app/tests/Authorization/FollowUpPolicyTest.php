<?php

use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Livewire\FollowUps\Panel;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

/*
| Spec §3 "Seguimientos": own tutor ✅ · admin — (C-10) · student —.
| Dataset [role, ability, own?, closed?, allowed] + the Livewire component (200 vs 403).
*/

function fuActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
        'admin_tutor' => tap(User::factory()->admin()->create(), fn (User $u) => $u->assignRole('tutor')),
    };
}

function fuPlacement(User $actor, string $role, bool $own): Placement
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

function fuFollowUp(Placement $placement, bool $closed): FollowUp
{
    $followUp = FollowUp::query()->firstOrCreate(['placement_id' => $placement->id, 'sequence' => 1]);
    if ($closed) {
        $followUp->held_on = now()->toImmutable()->startOfDay();
        $followUp->type = 'presential';
        $followUp->save();
        $followUp->status = FollowUpStatus::Closed;
        $followUp->save();
    }

    return $followUp->refresh();
}

it('applies the §3 matrix to follow-ups', function (string $role, string $ability, bool $own, bool $closed, bool $allowed) {
    $user = fuActor($role);
    $placement = fuPlacement($user, $role, $own);

    $result = in_array($ability, ['viewAny', 'create'], true)
        ? $user->can($ability, [FollowUp::class, $placement])
        : $user->can($ability, fuFollowUp($placement, $closed));

    expect($result)->toBe($allowed);
})->with([
    // list / create: own tutor only
    ['tutor', 'viewAny', true, false, true],
    ['tutor', 'viewAny', false, false, false],
    ['admin', 'viewAny', false, false, false],
    ['student', 'viewAny', true, false, false],
    ['tutor', 'create', true, false, true],
    ['tutor', 'create', false, false, false],
    ['admin', 'create', false, false, false],
    ['student', 'create', true, false, false],
    // view
    ['tutor', 'view', true, false, true],
    ['tutor', 'view', false, false, false],
    ['admin', 'view', false, false, false],
    ['student', 'view', true, false, false],
    // edit / close: own tutor and only while open
    ['tutor', 'update', true, false, true],
    ['tutor', 'update', true, true, false],
    ['tutor', 'update', false, false, false],
    ['admin', 'update', false, false, false],
    ['student', 'update', true, false, false],
    ['tutor', 'close', true, false, true],
    ['tutor', 'close', true, true, false],
    ['tutor', 'close', false, false, false],
    ['admin', 'close', false, false, false],
    // reopen: own tutor and only when closed (RF-SEG-05)
    ['tutor', 'reopen', true, true, true],
    ['tutor', 'reopen', true, false, false],
    ['tutor', 'reopen', false, true, false],
    ['admin', 'reopen', false, true, false],
    ['student', 'reopen', true, true, false],
    // an admin who also tutors this placement acts as its tutor
    ['admin_tutor', 'update', true, false, true],
    ['admin_tutor', 'reopen', true, true, true],
    // never deleted
    ['tutor', 'delete', true, false, false],
]);

it('lets only the own tutor mount the follow-ups panel', function (string $role, bool $own, bool $allowed) {
    $user = fuActor($role);
    $placement = fuPlacement($user, $role, $own);

    $test = Livewire::actingAs($user)->test(Panel::class, ['placement' => $placement]);
    $allowed ? $test->assertOk() : $test->assertForbidden();
})->with([
    ['tutor', true, true],
    ['tutor', false, false],
    ['admin', false, false],
    ['student', true, false],
]);

it('stops a former tutor from writing once the placement is reassigned', function (string $method) {
    $owner = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($owner)->create();
    fuFollowUp($placement, $method === 'askReopen');

    $test = Livewire::actingAs($owner)->test(Panel::class, ['placement' => $placement]);
    $placement->tutor_id = User::factory()->tutor()->create()->id;
    $placement->save();

    expect(fn () => $test->call($method, 1))->toThrow(ModelNotFoundException::class);
})->with(['edit', 'askReopen']);

it('hides the follow-ups tab from admin and student in the file (C-10)', function () {
    $tutor = User::factory()->tutor()->create();
    $student = User::factory()->student()->create();
    $placement = Placement::factory()->forStudentUser($student)->tutoredBy($tutor)->create();

    $this->actingAs(User::factory()->admin()->create())->get(route('placements.show', $placement))
        ->assertOk()->assertDontSee('placement-tab-follow_ups');
    $this->actingAs($student)->get(route('placements.show', $placement))
        ->assertOk()->assertDontSee('placement-tab-follow_ups');
    $this->actingAs($tutor)->get(route('placements.show', $placement))
        ->assertOk()->assertSee('placement-tab-follow_ups');
});
