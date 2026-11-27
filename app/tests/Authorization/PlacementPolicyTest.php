<?php

use App\Domain\Placements\Models\Placement;
use App\Models\User;

/*
| Spec §3 matrix as a dataset: role × ability × own/other → allowed?
| Pattern for every epic: add rows to this file's dataset or create one per policy.
*/

function actor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

/** Placement "own" for the actor (tutored by them / their own), or someone else's. */
function placementFor(User $actor, string $role, bool $own): Placement
{
    if (! $own) {
        return Placement::factory()->tutoredBy(User::factory()->tutor()->create())->create();
    }

    return match ($role) {
        'tutor' => Placement::factory()->tutoredBy($actor)->create(),
        'student' => Placement::factory()->forStudentUser($actor)->create(),
        default => Placement::factory()->create(),
    };
}

it('applies the §3 matrix to placements', function (string $role, string $ability, bool $own, bool $allowed) {
    $user = actor($role);
    $placement = placementFor($user, $role, $own);

    expect($user->can($ability, $placement))->toBe($allowed);
})->with([
    // view
    ['admin', 'view', false, true],
    ['tutor', 'view', true, true],
    ['tutor', 'view', false, false],
    ['student', 'view', true, true],
    ['student', 'view', false, false],
    // edit student/company data
    ['admin', 'update', false, true],
    ['tutor', 'update', true, true],
    ['tutor', 'update', false, false],
    ['student', 'update', true, false],
    // modality and tutor assignment: admin only
    ['admin', 'updateModality', false, true],
    ['tutor', 'updateModality', true, false],
    ['admin', 'assignTutor', false, true],
    ['tutor', 'assignTutor', true, false],
    // instructor and student email
    ['admin', 'manageInstructor', false, true],
    ['tutor', 'manageInstructor', true, true],
    ['tutor', 'manageInstructor', false, false],
    ['student', 'manageInstructor', true, false],
    ['admin', 'updateStudentEmail', false, true],
    ['tutor', 'updateStudentEmail', true, true],
    ['student', 'updateStudentEmail', true, false],
    // send access: tutor only (C-14)
    ['admin', 'sendInvitation', false, false],
    ['tutor', 'sendInvitation', true, true],
    ['tutor', 'sendInvitation', false, false],
    ['student', 'sendInvitation', true, false],
    // tutoring content: own tutor only (C-10)
    ['admin', 'viewTutoring', false, false],
    ['tutor', 'viewTutoring', true, true],
    ['tutor', 'viewTutoring', false, false],
    ['student', 'viewTutoring', true, false],
    ['student', 'viewPlan', true, true],
    ['student', 'viewPlan', false, false],
    // report PDF: admin + own tutor
    ['admin', 'generateReport', false, true],
    ['tutor', 'generateReport', true, true],
    ['tutor', 'generateReport', false, false],
    ['student', 'generateReport', true, false],
    // never deleted by hand
    ['admin', 'delete', false, false],
]);

it('restricts the list and manual creation (RF-LST-04, RF-ALT-01)', function (string $role, bool $viewAny, bool $create) {
    $user = actor($role);

    expect($user->can('viewAny', Placement::class))->toBe($viewAny)
        ->and($user->can('create', Placement::class))->toBe($create);
})->with([
    ['admin', true, true],
    ['tutor', true, false],
    ['student', false, false],
]);

it('stops following a placement when the tutor changes (ADR-08)', function () {
    $tutor = actor('tutor');
    $placement = placementFor($tutor, 'tutor', true);
    expect($tutor->can('view', $placement))->toBeTrue();

    $placement->tutor_id = User::factory()->tutor()->create()->id;
    $placement->save();

    expect($tutor->can('view', $placement->fresh()))->toBeFalse();
});
