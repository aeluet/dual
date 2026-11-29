<?php

use App\Domain\Placements\Actions\IsComplete;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('encrypts the DNI and stores an HMAC blind index (ADR-12)', function () {
    $student = Student::factory()->create(['dni' => '12345678-z']);

    $raw = DB::table('students')->where('id', $student->id)->first();
    expect($raw->dni)->not->toContain('12345678')
        ->and($raw->dni_hash)->toBe(hash_hmac('sha256', '12345678Z', base64_decode('dGVzdC1kbmktaGFzaC1rZXktZm9yLXBlc3QtcnVucw==')))
        ->and($student->fresh()->dni)->toBe('12345678Z')
        ->and(Student::findByDni(' 12345678z ')?->id)->toBe($student->id);
});

it('enforces DNI uniqueness through the blind index', function () {
    Student::factory()->create(['dni' => '12345678Z']);
    Student::factory()->create(['dni' => '12345678z']);
})->throws(UniqueConstraintViolationException::class);

it('never writes the DNI into the activity log', function () {
    $student = Student::factory()->create(['dni' => '12345678Z']);
    $student->update(['first_name' => 'Miren']);

    $json = DB::table('activity_log')->pluck('attribute_changes')->implode(' ');
    expect($json)->not->toContain('12345678')->and($json)->toContain('Miren');
});

it('encrypts instructor phones (SEC-12)', function () {
    $instructor = Instructor::factory()->create(['phone' => '600123123']);

    expect(DB::table('instructors')->where('id', $instructor->id)->value('phone'))->not->toContain('600123123')
        ->and($instructor->fresh()->phone)->toBe('600123123');
});

it('normalises companies and flags natural persons (C-7, A-9)', function () {
    $company = Company::factory()->create(['cif' => 'x-1234567-l', 'name' => 'Pérez Instalazioak, S.L.']);

    expect($company->cif)->toBe('X1234567L')
        ->and($company->is_natural_person)->toBeTrue()
        ->and($company->name_normalized)->toBe('perez instalazioak');
});

it('never deletes companies that have placements (RF-RET-04)', function () {
    $placement = Placement::factory()->create();
    DB::table('companies')->where('id', $placement->company_id)->delete();
})->throws(QueryException::class);

it('enforces one placement per student and academic year (§8.2)', function () {
    $placement = Placement::factory()->create();
    Placement::factory()->create(['student_id' => $placement->student_id, 'academic_year_id' => $placement->academic_year_id]);
})->throws(UniqueConstraintViolationException::class);

it('computes purge_after from the academic year end (A-7)', function () {
    $placement = Placement::factory()->create();
    $placement->load('academicYear');

    expect($placement->purge_after?->toDateString())->toBe($placement->academicYear->ends_on->addYears(2)->toDateString());
});

it('derives the status on save (A-4, A-3)', function () {
    config(['dual.features.planning' => false]); // Phase-1 behaviour (A-3); Phase 2: tests/Feature/Planning
    $this->travelTo('2026-11-27');
    $placement = Placement::factory()->create(['starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
    expect($placement->status)->toBe(PlacementStatus::InProgress);

    $placement->update(['starts_on' => '2027-01-10']);
    expect($placement->status)->toBe(PlacementStatus::PendingStart);

    $placement->update(['withdrawn_on' => '2026-11-20', 'withdrawal_reason' => 'RENUNCIA']);
    expect($placement->status)->toBe(PlacementStatus::Withdrawn);
});

it('reports what is missing for a complete file (§8.1)', function () {
    $placement = Placement::factory()->create(['company_id' => null]);

    expect(app(IsComplete::class)->missing($placement))->toBe(['company', 'tutor']);
});

it('fires PlacementBecameComplete once when the tutor completes the file', function () {
    Event::fake([PlacementBecameComplete::class]);
    $placement = Placement::factory()->create();
    Event::assertNotDispatched(PlacementBecameComplete::class);
    expect($placement->completed_at)->toBeNull();

    $placement->tutor_id = User::factory()->tutor()->create()->id;
    $placement->save();
    $placement->update(['ends_on' => '2027-06-20']); // still complete: no second event

    Event::assertDispatchedTimes(PlacementBecameComplete::class, 1);
    expect($placement->fresh()->completed_at)->not->toBeNull();
});

it('re-evaluates completeness when the student changes', function () {
    Event::fake([PlacementBecameComplete::class]);
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    expect($placement->fresh()->completed_at)->not->toBeNull();

    DB::table('students')->where('id', $placement->student_id)->update(['first_name' => '']);
    $student = Student::query()->findOrFail($placement->student_id);
    $student->first_name = '';
    $student->last_name_1 = 'Aldatua';
    $student->save();

    expect($placement->fresh()->completed_at)->toBeNull();
});

it('prevents lazy loading outside production (RNF-06)', function () {
    Placement::factory()->count(2)->create();
    Placement::query()->get()->first()?->student;
})->throws(LazyLoadingViolationException::class);
