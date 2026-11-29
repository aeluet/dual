<?php

use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/*
| Spec §3 "Evaluación final": own tutor ✅ · admin — (C-10: not on screen; only inside the E14
| report) · student —. Dataset [role, ability, own?, state, allowed]. The HTTP/Livewire rows are
| added by E13 together with the screens.
*/

function evActor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
        'admin_tutor' => tap(User::factory()->admin()->create(), fn (User $u) => $u->assignRole('tutor')),
    };
}

function evPlacement(User $actor, string $role, bool $own): Placement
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

it('applies the §3 matrix to the final evaluation', function (string $role, string $ability, bool $own, string $state, bool $allowed) {
    $user = evActor($role);
    $placement = evPlacement($user, $role, $own);

    if (in_array($ability, ['viewAny', 'create'], true)) {
        expect($user->can($ability, [Evaluation::class, $placement]))->toBe($allowed);

        return;
    }

    $factory = Evaluation::factory()->state(['placement_id' => $placement->id]);
    $evaluation = match ($state) {
        'completed' => $factory->completed()->create(),
        'closed' => $factory->closed()->create(),
        default => $factory->create(),
    };

    expect($user->can($ability, $evaluation->fresh()))->toBe($allowed);
})->with([
    ['tutor', 'viewAny', true, 'draft', true],
    ['tutor', 'viewAny', false, 'draft', false],
    ['admin', 'viewAny', false, 'draft', false],
    ['admin_tutor', 'viewAny', true, 'draft', true],
    ['student', 'viewAny', true, 'draft', false],
    ['tutor', 'create', true, 'draft', true],
    ['tutor', 'create', false, 'draft', false],
    ['admin', 'create', false, 'draft', false],
    ['student', 'create', true, 'draft', false],
    ['tutor', 'view', true, 'closed', true],
    ['tutor', 'view', false, 'draft', false],
    ['admin', 'view', false, 'completed', false],
    ['admin_tutor', 'view', false, 'draft', false],
    ['student', 'view', true, 'closed', false],
    ['tutor', 'update', true, 'draft', true],
    ['tutor', 'update', true, 'completed', true],
    ['tutor', 'update', true, 'closed', false],
    ['tutor', 'update', false, 'draft', false],
    ['admin', 'update', false, 'draft', false],
    ['tutor', 'complete', true, 'draft', true],
    ['tutor', 'complete', true, 'completed', false],
    ['tutor', 'reopen', true, 'completed', true],
    ['tutor', 'reopen', true, 'closed', false],
    ['tutor', 'close', true, 'completed', true],
    ['tutor', 'close', true, 'draft', false],
    ['tutor', 'close', false, 'completed', false],
    ['tutor', 'downloadPdf', true, 'closed', true],
    ['tutor', 'downloadPdf', false, 'draft', false],
    ['admin', 'downloadPdf', false, 'draft', false],
    ['student', 'downloadPdf', true, 'draft', false],
    ['tutor', 'delete', true, 'draft', false],
    ['admin', 'delete', false, 'draft', false],
]);
