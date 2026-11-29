<?php

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Actions\ChangeInstructor;
use App\Domain\Placements\Actions\CreateManualPlacement;
use App\Domain\Placements\Actions\RefreshStatuses;
use App\Domain\Placements\Actions\UpdateInstructor;
use App\Domain\Placements\Actions\UpdatePlacementDetails;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Events\InstructorAssigned;
use App\Domain\Placements\Events\StudentEmailChanged;
use App\Domain\Placements\Exceptions\PlacementAlreadyExists;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\CompanyData;
use App\Domain\Placements\Support\InstructorData;
use App\Domain\Placements\Support\ManualPlacementData;
use App\Domain\Placements\Support\PeriodData;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\AcademicYearFactory;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

function e5ManualData(array $overrides = []): ManualPlacementData
{
    $year = AcademicYearFactory::current();
    $args = array_merge([
        'dni' => '12345678Z',
        'firstName' => 'Ane',
        'lastName1' => 'Etxeberria',
        'lastName2' => 'Gil',
        'sex' => 'M',
        'email' => 'ane@example.com',
        'cycleId' => Cycle::factory()->create()->id,
        'academicYearId' => $year->id,
        'modality' => Modality::Orokorra,
        'contractType' => null,
        'companyId' => null,
        'company' => new CompanyData('b12345674', 'Adibide S.L.', 'Gipuzkoa'),
        'startsOn' => null,
        'endsOn' => null,
        'periods' => [
            new PeriodData(CarbonImmutable::parse('2026-09-07'), CarbonImmutable::parse('2026-09-18'), ['L', 'M', 'X', 'J', 'V'], '08:00', '14:00'),
            new PeriodData(CarbonImmutable::parse('2027-01-11'), CarbonImmutable::parse('2027-01-15'), ['L', 'M', 'X', 'J', 'V'], '08:00', '13:00', '15:00', '17:00'),
        ],
        'tutorId' => null,
    ], $overrides);

    return new ManualPlacementData(...$args);
}

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

it('creates a manual placement with student, new company and computed periods', function () {
    $placement = app(CreateManualPlacement::class)(e5ManualData(), $this->admin);

    expect($placement->source)->toBe(PlacementSource::Manual)
        ->and($placement->modality)->toBe(Modality::Orokorra)
        ->and($placement->starts_on->toDateString())->toBe('2026-09-07')
        ->and($placement->ends_on->toDateString())->toBe('2027-01-15')
        ->and($placement->periods()->pluck('total_hours')->all())->toBe([60, 35])
        ->and(Company::query()->where('cif', 'B12345674')->exists())->toBeTrue()
        ->and(Student::findByDni('12345678z')?->first_name)->toBe('Ane')
        ->and($placement->tutor_id)->toBeNull();
});

it('links an existing DNI instead of duplicating the student (E5 acceptance)', function () {
    $existing = Student::factory()->create(['dni' => '12345678Z', 'first_name' => 'Ane', 'email' => null]);
    Placement::factory()->create(['student_id' => $existing->id, 'academic_year_id' => AcademicYear::factory()->forYear(2020)->create()->id]);

    $placement = app(CreateManualPlacement::class)(e5ManualData(['dni' => ' 12345678-z ', 'firstName' => 'Otro']), $this->admin);

    expect(Student::query()->count())->toBe(1)
        ->and($placement->student_id)->toBe($existing->id)
        ->and($existing->fresh()->first_name)->toBe('Ane')       // known data kept
        ->and($existing->fresh()->email)->toBe('ane@example.com'); // gaps filled
});

it('refuses a second placement in the same academic year (§8.2)', function () {
    app(CreateManualPlacement::class)(e5ManualData(), $this->admin);
    app(CreateManualPlacement::class)(e5ManualData(), $this->admin);
})->throws(PlacementAlreadyExists::class);

it('reuses an existing company by CIF and assigns the tutor', function () {
    $company = Company::factory()->create(['cif' => 'B12345674']);
    $tutor = User::factory()->tutor()->create();

    $placement = app(CreateManualPlacement::class)(e5ManualData(['tutorId' => $tutor->id]), $this->admin);

    expect($placement->company_id)->toBe($company->id)
        ->and($placement->tutor_id)->toBe($tutor->id)
        ->and($placement->completed_at)->not->toBeNull();
});

it('changes the instructor keeping the history (RF-INS-02)', function () {
    Event::fake([InstructorAssigned::class]);
    $placement = Placement::factory()->create();
    $change = app(ChangeInstructor::class);

    CarbonImmutable::setTestNow('2026-10-01');
    $first = $change($placement, new InstructorData('Jon', 'Agirre', '600111222', 'jon@example.com'), $this->admin);
    CarbonImmutable::setTestNow('2026-11-15');
    $second = $change($placement, new InstructorData('Miren', 'Lasa'), $this->admin);
    CarbonImmutable::setTestNow();

    expect($first->fresh()->to_date->toDateString())->toBe('2026-11-14')
        ->and($second->to_date)->toBeNull()
        ->and($placement->currentInstructorAssignment()->first()->instructor_id)->toBe($second->instructor_id)
        ->and(PlacementInstructor::query()->where('placement_id', $placement->id)->count())->toBe(2)
        ->and(Instructor::query()->find($first->instructor_id)->phone)->toBe('600111222');
    Event::assertDispatchedTimes(InstructorAssigned::class, 2);
});

it('re-selecting the current instructor is a no-op, and instructors of another company are refused', function () {
    $placement = Placement::factory()->create();
    $first = app(ChangeInstructor::class)($placement, new InstructorData('Jon', 'Agirre'));
    $again = app(ChangeInstructor::class)($placement, Instructor::query()->findOrFail($first->instructor_id));

    expect($again->id)->toBe($first->id);
    expect(fn () => app(ChangeInstructor::class)($placement, Instructor::factory()->create()))->toThrow(DomainException::class);
});

it('updates instructor details without the phone in the audit log', function () {
    $instructor = Instructor::factory()->create();
    app(UpdateInstructor::class)($instructor, new InstructorData('Jon', 'Agirre', '699000000'));

    expect($instructor->fresh()->phone)->toBe('699000000')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('699000000');
});

it('updates student, placement and company data; email change fires the event', function () {
    Event::fake([StudentEmailChanged::class]);
    $placement = Placement::factory()->create();

    app(UpdatePlacementDetails::class)(
        $placement,
        ['first_name' => '  Ane   Miren ', 'email' => 'NEW@Example.com', 'dni' => '00000000T'],
        ['contract_type' => 'kontratua', 'tutor_id' => 999],
        ['name' => 'Berria S.L.', 'cif' => 'X'],
    );

    $placement->refresh();
    expect($placement->student->first_name)->toBe('Ane Miren')
        ->and($placement->student->email)->toBe('new@example.com')
        ->and($placement->contract_type?->value)->toBe('kontratua')
        ->and($placement->tutor_id)->toBeNull()
        ->and($placement->company->name)->toBe('Berria S.L.');
    Event::assertDispatched(StudentEmailChanged::class);
});

it('a manual withdrawal sets status baja', function () {
    $placement = Placement::factory()->create();
    app(UpdatePlacementDetails::class)($placement, [], ['withdrawn_on' => '2026-10-10', 'withdrawal_reason' => 'Renuncia']);

    expect($placement->fresh()->status)->toBe(PlacementStatus::Withdrawn);
});

it('refreshes statuses that moved with the dates (dual:refresh-statuses)', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    $this->travelTo(CarbonImmutable::parse('2026-08-01'));
    $placement = Placement::factory()->create(['starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
    expect($placement->fresh()->status)->toBe(PlacementStatus::PendingStart);

    $this->travelTo(CarbonImmutable::parse('2026-09-02'));
    expect(app(RefreshStatuses::class)(dryRun: true))->toBe(1)
        ->and($placement->fresh()->status)->toBe(PlacementStatus::PendingStart);

    $this->artisan('dual:refresh-statuses')->assertSuccessful();
    expect($placement->fresh()->status)->toBe(PlacementStatus::InProgress)
        ->and(app(RefreshStatuses::class)())->toBe(0);
});

it('schedules dual:refresh-statuses daily at 06:00', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'dual:refresh-statuses'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('0 6 * * *');
});
