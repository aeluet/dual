<?php

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Actions\ChangeInstructor;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\InstructorData;
use App\Livewire\Dashboard\AdminHome;
use App\Livewire\Dashboard\StudentHome;
use App\Livewire\Dashboard\TutorHome;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function dashPlacement(?User $tutor, string $firstName, array $attributes = []): Placement
{
    $factory = Placement::factory()
        ->for(Student::factory()->state(['first_name' => $firstName, 'last_name_1' => 'Proba', 'last_name_2' => null]));

    return ($tutor ? $factory->tutoredBy($tutor) : $factory)->create($attributes + ['starts_on' => '2026-01-01', 'ends_on' => '2026-05-01']);
}

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-01-20 09:00')));

it('gives the tutor counters, checklist, students and the access / instructor lists (RF-DSH-01)', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    $tutor = User::factory()->tutor()->create();
    $ane = dashPlacement($tutor, 'Ane');
    dashPlacement($tutor, 'Mikel');
    dashPlacement(User::factory()->tutor()->create(), 'Beñat');
    app(ChangeInstructor::class)($ane, new InstructorData('Miren', 'Instruktorea'));

    Livewire::actingAs($tutor)->test(TutorHome::class)
        ->assertOk()
        ->assertSee(__('dashboard.tutor.overdue'))
        ->assertSee(__('dashboard.tutor.checklist_title'))
        ->assertSee('Proba, Ane')
        ->assertSee('Proba, Mikel')
        ->assertDontSee('Beñat')
        ->assertSee(__('dashboard.tutor.without_access_title'))
        ->assertSee(__('dashboard.tutor.send_access'))
        // Ane: documents + send access overdue; Mikel: + instructor (due 2026-01-08)
        ->assertViewHas('counts', fn (array $c) => $c['overdue'] === 5)
        ->assertViewHas('withoutInstructor', fn ($list) => $list->pluck('student.first_name')->all() === ['Mikel'])
        ->assertViewHas('withoutAccess', fn ($list) => $list->count() === 2);
});

it('shows a useful empty state to a tutor without students (UX-10)', function () {
    Livewire::actingAs(User::factory()->tutor()->create())->test(TutorHome::class)
        ->assertSee(__('dashboard.tutor.empty_title'))
        ->assertDontSee(__('dashboard.tutor.checklist_title'));
});

it('gives the student their data, instructor, tutor e-mail and documents (RF-DSH-02)', function () {
    $tutor = User::factory()->tutor()->create(['name' => 'Iker Tutorea', 'email' => 'iker@ikastetxea.test']);
    $student = User::factory()->student()->create();
    $placement = Placement::factory()->forStudentUser($student)->tutoredBy($tutor)->create();
    dashPlacement(User::factory()->tutor()->create(), 'Beñat');
    app(ChangeInstructor::class)($placement, new InstructorData('Miren', 'Instruktorea', null, 'miren@enpresa.test'));

    Livewire::actingAs($student)->test(StudentHome::class)
        ->assertOk()
        ->assertSee($placement->student->full_name)
        ->assertSee('Miren Instruktorea')
        ->assertSee('miren@enpresa.test')
        ->assertSee('iker@ikastetxea.test')
        ->assertSee(__('documents.panel.title'))
        ->assertDontSee('Beñat');
});

it('shows a useful empty state to a student without placement', function () {
    Livewire::actingAs(User::factory()->student()->create())->test(StudentHome::class)
        ->assertSee(__('dashboard.student.empty_title'));
});

it('gives the admin companies, modalities, breakdown, incomplete, overdue by tutor and incidents (RF-DSH-03)', function () {
    $iker = User::factory()->tutor()->create(['name' => 'Iker Tutorea']);
    $company = Company::factory()->create();
    $a = dashPlacement($iker, 'Ane', ['company_id' => $company->id]);
    dashPlacement($iker, 'Mikel', ['company_id' => $company->id, 'modality' => Modality::Orokorra]);
    dashPlacement(null, 'Jon'); // no tutor → incomplete

    $followUp = FollowUp::query()->where('placement_id', $a->id)->where('sequence', 1)->firstOrFail();
    $followUp->has_incident = true;
    $followUp->incidents = 'Testu sekretua';
    $followUp->save();

    Livewire::actingAs(User::factory()->admin()->create())->test(AdminHome::class)
        ->assertOk()
        ->assertViewHas('companies', 2)
        ->assertViewHas('total', 3)
        ->assertViewHas('modalities', fn (array $m) => $m['orokorra']['total'] === 1 && $m['intentsiboa']['total'] === 2)
        ->assertViewHas('breakdown', fn (array $rows) => array_sum(array_column($rows, 'total')) === 3)
        ->assertViewHas('incomplete', 1)
        ->assertViewHas('withoutTutor', 1)
        ->assertViewHas('overdue', fn ($rows) => $rows->first()['tutor'] === 'Iker Tutorea')
        ->assertSee('Iker Tutorea')
        ->assertSee('Proba, Ane')
        ->assertSee(__('tasks.labels.follow_up', ['n' => 1, 'total' => 3]))
        ->assertDontSee('Testu sekretua'); // C-10: never the content
});

it('filters the admin figures by academic year', function () {
    dashPlacement(User::factory()->tutor()->create(), 'Ane');

    Livewire::actingAs(User::factory()->admin()->create())->test(AdminHome::class)
        ->set('year', '999999')->assertViewHas('total', 1) // unknown → current year
        ->set('year', 'all')->assertViewHas('total', 1);
});

it('renders the right blocks on / for each role, several for a multi-role user', function () {
    $this->actingAs(User::factory()->tutor()->create())->get('/')->assertOk()
        ->assertSee('data-dashboard="tutor"', false)->assertDontSee('data-dashboard="admin"', false);
    $this->actingAs(User::factory()->student()->create())->get('/')->assertOk()
        ->assertSee('data-dashboard="student"', false)->assertDontSee('data-dashboard="tutor"', false);

    $both = User::factory()->admin()->create(['two_factor_confirmed_at' => now()]);
    $both->assignRole('tutor');
    config(['dual.security.admin_two_factor_required' => false]);
    $this->actingAs($both)->get('/')->assertOk()
        ->assertSee('data-dashboard="admin"', false)->assertSee('data-dashboard="tutor"', false)
        ->assertSee(__('dashboard.as_role', ['role' => __('identity.roles.tutor')]));
});

it('forbids each dashboard component to the other roles', function (string $component, string $role) {
    $user = match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };

    Livewire::actingAs($user)->test($component)->assertForbidden();
})->with([
    [AdminHome::class, 'tutor'],
    [AdminHome::class, 'student'],
    [TutorHome::class, 'admin'],
    [TutorHome::class, 'student'],
    [StudentHome::class, 'admin'],
    [StudentHome::class, 'tutor'],
]);
