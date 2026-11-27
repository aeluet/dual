<?php

use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Livewire\Placements\Details;
use App\Livewire\Placements\InstructorPanel;
use App\Models\User;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;

/*
| ADR-0017 · shared companies and instructors (M3). role × action × scope → allowed, where
| scope = own (every placement of the company / every current assignment is the actor's),
| shared (the actor's and another tutor's) or other (only another tutor's).
*/

function m3Actor(string $role): User
{
    return match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };
}

/** @return array{0: Placement, 1: Company, 2: Instructor} the actor's placement (or another's), its company and current instructor */
function m3Setup(User $actor, string $role, string $scope): array
{
    $other = User::factory()->tutor()->create();
    $company = Company::factory()->create();
    $instructor = Instructor::factory()->create(['company_id' => $company->id]);

    $mine = match (true) {
        $scope === 'other' => Placement::factory()->tutoredBy($other),
        $role === 'tutor' => Placement::factory()->tutoredBy($actor),
        $role === 'student' => Placement::factory()->forStudentUser($actor)->tutoredBy($other),
        default => Placement::factory()->tutoredBy($other),
    };
    $placement = $mine->create(['company_id' => $company->id]);
    PlacementInstructor::factory()->create(['placement_id' => $placement->id, 'instructor_id' => $instructor->id]);

    if ($scope === 'shared') {
        $theirs = Placement::factory()->tutoredBy($other)->create(['company_id' => $company->id]);
        PlacementInstructor::factory()->create(['placement_id' => $theirs->id, 'instructor_id' => $instructor->id]);
    }

    return [$placement, $company, $instructor];
}

it('applies the shared company/instructor rules in the policies', function (string $role, string $ability, string $scope, bool $allowed) {
    $user = m3Actor($role);
    [$placement, $company, $instructor] = m3Setup($user, $role, $scope);

    $target = match ($ability) {
        'changeCompany' => $placement,
        'updateCompany' => $company,
        'updateInstructor' => $instructor,
    };
    $gate = $ability === 'changeCompany' ? 'changeCompany' : 'update';

    expect($user->can($gate, $target))->toBe($allowed);
})->with([
    // move the placement to another company: admin only
    ['admin', 'changeCompany', 'other', true],
    ['tutor', 'changeCompany', 'own', false],
    ['student', 'changeCompany', 'own', false],
    // company name/territory
    ['admin', 'updateCompany', 'shared', true],
    ['tutor', 'updateCompany', 'own', true],
    ['tutor', 'updateCompany', 'shared', false],
    ['tutor', 'updateCompany', 'other', false],
    ['student', 'updateCompany', 'own', false],
    // instructor details
    ['admin', 'updateInstructor', 'shared', true],
    ['tutor', 'updateInstructor', 'own', true],
    ['tutor', 'updateInstructor', 'shared', false],
    ['tutor', 'updateInstructor', 'other', false],
    ['student', 'updateInstructor', 'own', false],
]);

it('treats a company with an untutored placement as shared', function () {
    $tutor = User::factory()->tutor()->create();
    [, $company] = m3Setup($tutor, 'tutor', 'own');
    Placement::factory()->create(['company_id' => $company->id, 'tutor_id' => null]);

    expect($tutor->can('update', $company))->toBeFalse();
});

it('does not let the tutor move their placement to another company', function () {
    $tutor = User::factory()->tutor()->create();
    [$placement] = m3Setup($tutor, 'tutor', 'own');
    $foreign = Company::factory()->create();
    $this->actingAs($tutor);

    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')
        ->call('selectCompany', $foreign->id)
        ->assertForbidden();

    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')
        ->set('file.company_id', (string) $foreign->id)
        ->call('save');

    expect($placement->fresh()->company_id)->not->toBe($foreign->id);
});

it('lets the admin move a placement to another company with the search', function () {
    $admin = User::factory()->admin()->create();
    [$placement] = m3Setup($admin, 'admin', 'other');
    $foreign = Company::factory()->create(['name' => 'Beste Enpresa S.L.']);
    $this->actingAs($admin);

    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')
        ->set('companySearch', 'beste enpresa')->assertSee('Beste Enpresa S.L.')
        ->call('selectCompany', $foreign->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($placement->fresh()->company_id)->toBe($foreign->id);
});

it('does not expose the company search to clients (student, tutor)', function (string $role) {
    $user = m3Actor($role);
    [$placement] = m3Setup($user, $role, 'own');
    Company::factory()->create(['name' => 'Sekretua S.L.']);
    $this->actingAs($user);

    Livewire::test(Details::class, ['placement' => $placement])->call('companyResults');
})->with(['student', 'tutor'])->throws(MethodNotFoundException::class);

it('lets the tutor edit a company that only they tutor', function () {
    $tutor = User::factory()->tutor()->create();
    [$placement, $company] = m3Setup($tutor, 'tutor', 'own');
    $this->actingAs($tutor);

    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')
        ->assertDontSee(__('placement_file.company_shared_readonly'))
        ->set('company.name', 'Izen Berria S.L.')
        ->call('save')
        ->assertHasNoErrors();

    expect($company->fresh()->name)->toBe('Izen Berria S.L.');
});

it('shows a shared company read-only to the tutor and ignores changes', function () {
    $tutor = User::factory()->tutor()->create();
    [$placement, $company] = m3Setup($tutor, 'tutor', 'shared');
    $before = $company->name;
    $this->actingAs($tutor);

    Livewire::test(Details::class, ['placement' => $placement])
        ->call('edit')
        ->assertSee(__('placement_file.company_shared_readonly'))
        ->set('company.name', 'Hackeatua S.L.')
        ->set('file.ends_on', $placement->ends_on->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    expect($company->fresh()->name)->toBe($before);
});

it('forbids the tutor from editing an instructor shared with another tutor', function () {
    $tutor = User::factory()->tutor()->create();
    [$placement, , $instructor] = m3Setup($tutor, 'tutor', 'shared');
    $before = $instructor->first_name;
    $this->actingAs($tutor);

    Livewire::test(InstructorPanel::class, ['placement' => $placement])
        ->assertSee(__('placement_file.instructor.shared_readonly'))
        ->call('open', 'edit')
        ->assertForbidden();

    expect($instructor->fresh()->first_name)->toBe($before);
});

it('still lets the tutor change a shared instructor for a new one in their placement', function () {
    $tutor = User::factory()->tutor()->create();
    [$placement, , $instructor] = m3Setup($tutor, 'tutor', 'shared');
    $this->actingAs($tutor);

    Livewire::test(InstructorPanel::class, ['placement' => $placement])
        ->call('open', 'change')
        ->set('form.first_name', 'Ane')
        ->set('form.last_names', 'Berria Berria')
        ->call('save')
        ->assertHasNoErrors();

    $current = $placement->currentInstructorAssignment()->with('instructor')->first();
    expect($current->instructor->first_name)->toBe('Ane')
        ->and($instructor->assignments()->whereNull('to_date')->count())->toBe(1);
});

it('lets the tutor correct an instructor only they use', function () {
    $tutor = User::factory()->tutor()->create();
    [$placement, , $instructor] = m3Setup($tutor, 'tutor', 'own');
    $this->actingAs($tutor);

    Livewire::test(InstructorPanel::class, ['placement' => $placement])
        ->call('open', 'edit')
        ->set('form.first_name', 'Zuzendua')
        ->call('save')
        ->assertHasNoErrors();

    expect($instructor->fresh()->first_name)->toBe('Zuzendua');
});
