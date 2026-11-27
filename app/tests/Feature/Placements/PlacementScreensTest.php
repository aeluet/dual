<?php

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Notifications\StudentsAssigned;
use App\Domain\Placements\Support\ManualPlacementDraft;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Admin\Tutors\Assign;
use App\Livewire\Admin\Tutors\Cycles;
use App\Livewire\Placements\Create;
use App\Livewire\Placements\Details;
use App\Livewire\Placements\History;
use App\Livewire\Placements\Index;
use App\Livewire\Placements\InstructorPanel;
use App\Livewire\Placements\TutorPanel;
use App\Models\User;
use Database\Factories\AcademicYearFactory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

/** Fills the manual form with a valid new student and company. */
function e5FillCreate(Testable $c, Cycle $cycle, string $dni = '12345678Z'): Testable
{
    return $c->set('student.dni', $dni)
        ->set('student.first_name', 'Ane')
        ->set('student.last_name_1', 'Etxeberria')
        ->set('student.email', 'ane@example.com')
        ->set('training.cycle_id', (string) $cycle->id)
        ->set('companyMode', 'new')
        ->set('newCompany.cif', 'B12345674')
        ->set('newCompany.name', 'Adibide S.L.')
        ->set('periods.0.starts_on', '2026-09-07')
        ->set('periods.0.ends_on', '2026-09-18')
        ->set('periods.0.slot1_start', '08:00')
        ->set('periods.0.slot1_end', '14:00');
}

it('runs the whole flow: manual creation → tutor → complete file (event) → the tutor sees only theirs', function () {
    Event::fake([PlacementBecameComplete::class]);
    $cycle = Cycle::factory()->create();
    $tutor = User::factory()->tutor()->create();
    $otherTutor = User::factory()->tutor()->create();
    $foreign = Placement::factory()->tutoredBy($otherTutor)->create();

    // 1. manual creation (no tutor yet) → incomplete
    $this->actingAs($this->admin);
    e5FillCreate(Livewire::test(Create::class), $cycle)
        ->assertSee('60')                                  // computed hours shown live
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();
    $placement = Placement::query()->where('student_id', Student::findByDni('12345678Z')->id)->firstOrFail();
    expect($placement->completed_at)->toBeNull()
        ->and($placement->periods()->value('total_hours'))->toBe(60);
    Event::assertNotDispatched(PlacementBecameComplete::class, fn ($e) => $e->placement->is($placement));

    // 2. the admin assigns the tutor from the file → complete → event
    Livewire::test(TutorPanel::class, ['placement' => $placement])
        ->set('tutorId', (string) $tutor->id)->call('prepare')->assertDispatched('dialog-open')
        ->call('assign')->assertHasNoErrors();
    Event::assertDispatched(PlacementBecameComplete::class, fn ($e) => $e->placement->is($placement));
    Notification::assertSentTo($tutor, StudentsAssigned::class);

    // 3. the tutor sees their student, not the other tutor's one
    $this->actingAs($tutor);
    Livewire::test(Index::class)
        ->assertSee('Etxeberria, Ane')
        ->assertDontSee($foreign->student->last_name_1);
    $this->get(route('placements.show', $placement))->assertOk();
    $this->get(route('placements.show', $foreign))->assertNotFound(); // B7
});

it('links an existing DNI from the form and does not ask for the names again', function () {
    $student = Student::factory()->create(['dni' => '12345678Z', 'first_name' => 'Miren', 'last_name_1' => 'Lasa', 'last_name_2' => null]);
    Placement::factory()->create(['student_id' => $student->id, 'academic_year_id' => AcademicYear::factory()->forYear(2019)->create()->id]);
    $cycle = Cycle::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('student.dni', '12345678z')
        ->assertSee('Lasa, Miren')
        ->set('training.cycle_id', (string) $cycle->id)
        ->set('companyId', (string) Company::factory()->create()->id)
        ->set('dates.starts_on', '2026-09-01')
        ->set('dates.ends_on', '2027-06-30')
        ->call('save')
        ->assertHasNoErrors();

    expect(Student::query()->count())->toBe(1)->and($student->placements()->count())->toBe(2);
});

it('validates DNI and CIF control characters (RF-ALT-03)', function () {
    $this->actingAs($this->admin);
    e5FillCreate(Livewire::test(Create::class), Cycle::factory()->create(), '12345678A')
        ->set('newCompany.cif', 'B12345670')
        ->call('save')
        ->assertHasErrors(['student.dni', 'newCompany.cif']);
});

it('finds companies by CIF or name and fills their data (RF-ALT-04)', function () {
    $company = Company::factory()->create(['cif' => 'B12345674', 'name' => 'Zerbitzu Teknikoak S.L.']);
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('companySearch', 'zerbitzu')->assertSee('B12345674')
        ->set('companySearch', 'b1234567')->assertSee('Zerbitzu Teknikoak')
        ->call('selectCompany', $company->id)
        ->assertSet('companyId', (string) $company->id)
        ->assertSee('Gipuzkoa');
});

it('keeps an encrypted draft and restores it (UX-03)', function () {
    $this->actingAs($this->admin);
    Livewire::test(Create::class)->set('student.first_name', 'Borrador');

    expect(ManualPlacementDraft::load($this->admin->id)['student']['first_name'])->toBe('Borrador');
    Livewire::test(Create::class)->assertSet('student.first_name', 'Borrador')->assertSet('draftRestored', true)
        ->call('discardDraft')->assertSet('student.first_name', '');
    expect(ManualPlacementDraft::load($this->admin->id))->toBeNull();
});

it('filters the list and searches by exact DNI only for the admin (RF-LST-02)', function () {
    $tutor = User::factory()->tutor()->create();
    $a = Placement::factory()->tutoredBy($tutor)->create(['student_id' => Student::factory()->create(['dni' => '12345678Z', 'last_name_1' => 'Aaaaa'])->id]);
    $b = Placement::factory()->create(['student_id' => Student::factory()->create(['last_name_1' => 'Bbbbb'])->id, 'modality' => 'orokorra']);

    $this->actingAs($this->admin);
    Livewire::test(Index::class)->set('search', '12345678Z')->assertSee('Aaaaa')->assertDontSee('Bbbbb');
    Livewire::test(Index::class)->set('modality', 'orokorra')->assertSee('Bbbbb')->assertDontSee('Aaaaa');
    Livewire::test(Index::class)->set('tutor', 'none')->assertSee('Bbbbb')->assertDontSee('Aaaaa');
    Livewire::test(Index::class)->set('company', $b->company->cif)->assertSee('Bbbbb')->assertDontSee('Aaaaa');
    Livewire::test(Index::class)->set('search', 'bbb')->assertSee('Bbbbb')->assertDontSee('Aaaaa');

    // a tutor cannot search by DNI (it is treated as a name and finds nothing)
    $this->actingAs($tutor);
    Livewire::test(Index::class)->set('search', '12345678Z')->assertDontSee('Aaaaa');
});

it('shows the next pending task in the list (E5 + E8 integration)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $placement->tasks()->delete();
    $this->actingAs($tutor);

    Livewire::test(Index::class)->assertSee(__('students.list.columns.next_task'))->assertSee(__('tasks.next.none'));

    Task::factory()->create([
        'placement_id' => $placement->id, 'assignee_id' => $tutor->id, 'status' => 'pending', 'due_on' => now()->addDays(10),
    ]);

    Livewire::test(Index::class)->assertDontSee(__('tasks.next.none'));
});

it('exports the filtered list to Excel for the admin (RF-LST-03)', function () {
    Excel::fake();
    Placement::factory()->count(2)->create();
    $this->actingAs($this->admin);

    Livewire::test(Index::class)->call('export');

    Excel::matchByRegex();
    Excel::assertDownloaded('/ikasleak-.*\.xlsx/', fn ($export) => $export->collection()->count() === 2);
});

it('bulk-assigns from the assignment screen with a single email (E6)', function () {
    $tutor = User::factory()->tutor()->create();
    $placements = Placement::factory()->count(3)->create();
    $this->actingAs($this->admin);

    Livewire::test(Assign::class)
        ->assertSee($placements[0]->student->last_name_1)
        ->call('selectPage')
        ->assertSet('selected', fn ($s) => count($s) === 3)
        ->set('tutorId', (string) $tutor->id)
        ->call('prepare')->assertDispatched('dialog-open', id: 'confirm-bulk-assign')
        ->call('assign')->assertHasNoErrors()->assertSet('selected', []);

    expect(Placement::query()->where('tutor_id', $tutor->id)->count())->toBe(3);
    Notification::assertSentTo($tutor, StudentsAssigned::class, fn ($n) => $n->count === 3);
    Notification::assertCount(1);
});

it('manages the cycles of a tutor from the screen', function () {
    $tutor = User::factory()->tutor()->create();
    $cycle = Cycle::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(Cycles::class, ['tutor' => $tutor])
        ->set('cycleId', (string) $cycle->id)->call('add')
        ->assertSee($cycle->code)
        ->call('remove', $cycle->id)
        ->assertDispatched('announce');

    expect($tutor->cycles()->count())->toBe(0);
});

it('edits the data and records it in the history without the DNI (RF-EXP-04)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create(['imported_fields' => ['first_name']]);
    $dni = $placement->student->dni;
    $this->actingAs($tutor);

    Livewire::test(Details::class, ['placement' => $placement])
        ->assertSee(__('placement_file.imported'))
        ->call('edit')->set('student.first_name', 'Izenberri')->call('save')->assertHasNoErrors();

    Livewire::test(History::class, ['placement' => $placement])
        ->assertSee('Izenberri')
        ->assertSee($tutor->name)
        ->assertDontSee($dni);
});

it('adds and changes the instructor with the GDPR notice (RF-INS-04)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $this->actingAs($tutor);

    Livewire::test(InstructorPanel::class, ['placement' => $placement])
        ->call('open', 'change')
        ->assertSee(__('placement_file.instructor.gdpr_title'))
        ->set('form.first_name', 'Jon')->set('form.last_names', 'Agirre')->set('form.phone', '600 111 222')
        ->call('save')->assertHasNoErrors()
        ->assertSee('Jon Agirre')
        ->call('open', 'change')
        ->set('form.first_name', 'Miren')->set('form.last_names', 'Lasa')
        ->call('save')->assertHasNoErrors()
        ->assertSee('Miren Lasa')
        ->assertSee(__('placement_file.instructor.history'));

    expect($placement->instructorAssignments()->count())->toBe(2);
});

it('renders the list without lazy loading for 30 rows (RNF-06)', function () {
    Placement::factory()->count(30)->tutoredBy(User::factory()->tutor()->create())->create();
    $this->actingAs($this->admin);

    $this->get(route('placements.index'))->assertOk();
    // preventLazyLoading is on in tests: reaching here means no lazy loading happened.
    expect(true)->toBeTrue();
});

it('shows the menu entries by role (UX-02)', function () {
    $this->actingAs($this->admin)->get(route('home'))->assertSee(route('placements.index'))->assertSee(route('admin.tutors.index'));
    $this->actingAs(User::factory()->tutor()->create())->get(route('home'))->assertSee(route('placements.index'))->assertDontSee(route('admin.tutors.index'));
    $this->actingAs(User::factory()->student()->create())->get(route('home'))->assertDontSee(route('placements.index'));
});

it('uses the current academic year by default', function () {
    $year = AcademicYearFactory::current();
    $this->actingAs($this->admin);
    Livewire::test(Index::class)->assertSet('year', (string) $year->id);
});
