<?php

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Placements\Exceptions\CompanyDeletionForbidden;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Models\Student;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Retention\Actions\PseudonymiseCompany;
use App\Domain\Retention\Enums\PurgeRunMode;
use App\Domain\Retention\Models\PurgeRun;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Psr\Log\LoggerInterface;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\Retaining;

/*
| E15 · spec §12.2 "Retención": dual:purge deletes everything it must and NEVER the companies
| (RF-RET-02/04/05, C-7). Also: the dry-run changes nothing, the purge is idempotent, it is blocked
| without the flag (pending DPO) and the first real run needs --confirm-first-run (C-6), and a
| placement is purged only notice_days after the admin was told (RF-RET-03).
*/

beforeEach(function () {
    Storage::fake('documents');
    Storage::fake('imports');
    config(['dual.features.purge' => true]);
});

it('deletes every datum of an expired placement and keeps the company (§12.2)', function () {
    [, $placement, $account] = Retaining::fullPlacement();
    $control = Placement::factory()->create(['company_id' => $placement->company_id]);
    Retaining::expire($placement);

    $id = $placement->id;
    $studentId = $placement->student_id;
    $companyId = $placement->company_id;
    $instructorIds = PlacementInstructor::query()->where('placement_id', $id)->pluck('instructor_id')->all();
    $planId = IndividualPlan::query()->where('placement_id', $id)->value('id');
    $paths = Document::query()->where('placement_id', $id)->pluck('path')->all();
    expect($paths)->toHaveCount(3)
        ->and(FollowUpOutcome::query()->count())->toBeGreaterThan(0)
        ->and(Task::query()->where('placement_id', $id)->count())->toBeGreaterThan(0)
        ->and(Activity::query()->where('subject_type', Placement::class)->where('subject_id', $id)->count())->toBeGreaterThan(0);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect(Placement::query()->find($id))->toBeNull()
        ->and(PlacementPeriod::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(PlacementTutor::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(PlacementInstructor::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(IndividualPlan::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(PlanModule::query()->where('plan_id', $planId)->count())->toBe(0)
        ->and(PlanActivity::query()->count())->toBe(0)
        ->and(FollowUp::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(FollowUpOutcome::query()->count())->toBe(0)
        ->and(StudentReflection::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(Evaluation::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(DB::table('evaluation_module_grades')->count())->toBe(0)
        ->and(DB::table('evaluation_competency_grades')->count())->toBe(0)
        ->and(Document::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(Task::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(Invitation::query()->where('placement_id', $id)->count())->toBe(0)
        ->and(ImportRow::query()->where('target_id', $id)->count())->toBe(0)
        ->and(Student::query()->find($studentId))->toBeNull()
        ->and(User::query()->find($account->id))->toBeNull()
        ->and(DB::table('model_has_roles')->where('model_id', $account->id)->where('model_type', User::class)->count())->toBe(0)
        ->and(Instructor::query()->whereKey($instructorIds)->count())->toBe(0);   // P-5: no placement left

    foreach ($paths as $path) {
        Storage::disk('documents')->assertMissing($path);
    }

    // Audit entries about the placement, its children, the student and their account are gone.
    expect(Activity::query()->where('subject_type', Placement::class)->where('subject_id', $id)->count())->toBe(0)
        ->and(Activity::query()->where('properties->placement_id', $id)->count())->toBe(0)
        ->and(Activity::query()->where('subject_type', Student::class)->where('subject_id', $studentId)->count())->toBe(0)
        ->and(Activity::query()->where('causer_type', User::class)->where('causer_id', $account->id)->count())->toBe(0);

    // Companies are never deleted (RF-RET-04); the other placement is untouched.
    expect(Company::query()->find($companyId))->not->toBeNull()
        ->and(Placement::query()->find($control->id))->not->toBeNull()
        ->and(Student::query()->find($control->student_id))->not->toBeNull();

    $run = PurgeRun::query()->where('mode', PurgeRunMode::Real->value)->sole();
    expect($run->purged)->toBe(1)->and($run->summary['documents'])->toBe(3)->and($run->summary['users'])->toBe(1);
});

it('is idempotent: a second run finds nothing and changes nothing', function () {
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();
    $after = Retaining::snapshot();

    // From now on the confirmation is not needed (not the first run any more).
    $this->artisan('dual:purge')->assertSuccessful();

    expect(Retaining::snapshot())->toBe($after)
        ->and(PurgeRun::query()->where('mode', 'real')->latest('id')->value('purged'))->toBe(0);
});

it('dry-run lists what would be deleted and changes nothing, even with the flag off', function () {
    config(['dual.features.purge' => false]);
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement);
    $before = Retaining::snapshot();
    $paths = Document::query()->where('placement_id', $placement->id)->pluck('path')->all();

    $this->artisan('dual:purge', ['--dry-run' => true])
        ->expectsOutputToContain('DRY RUN')
        ->expectsOutputToContain('Placements that would be purged: 1')
        ->assertSuccessful();

    expect(Retaining::snapshot())->toBe($before);
    foreach ($paths as $path) {
        Storage::disk('documents')->assertExists($path);
    }
    $run = PurgeRun::query()->sole();
    expect($run->mode)->toBe(PurgeRunMode::DryRun)
        ->and($run->candidates)->toBe(1)
        ->and($run->summary['documents'])->toBe(3)
        ->and($run->summary['students'])->toBe(1);
});

it('never prints names or DNIs in the dry-run output', function () {
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement);

    $this->artisan('dual:purge', ['--dry-run' => true])
        ->doesntExpectOutputToContain($placement->student->last_name_1)
        ->doesntExpectOutputToContain($placement->student->dni)
        ->assertSuccessful();
});

it('refuses the real purge while the flag is off (pending DPO), and logs it', function () {
    config(['dual.features.purge' => false]);
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement);
    $before = Retaining::snapshot();
    $security = Mockery::spy(LoggerInterface::class);
    Log::shouldReceive('channel')->with('security')->andReturn($security);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertFailed();

    expect(Retaining::snapshot())->toBe($before)->and(PurgeRun::query()->count())->toBe(0);
    $security->shouldHaveReceived('info')->with('purge_refused', Mockery::on(fn (array $c) => $c['reason'] === 'feature_disabled'));
});

it('requires --confirm-first-run for the first real purge (C-6)', function () {
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement);
    $before = Retaining::snapshot();

    $this->artisan('dual:purge')->expectsOutputToContain('--confirm-first-run')->assertFailed();

    expect(Retaining::snapshot())->toBe($before)->and(PurgeRun::hasRealRun())->toBeFalse();
});

it('logs the real run in the security log with counts only', function () {
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement);
    $security = Mockery::spy(LoggerInterface::class);
    Log::shouldReceive('channel')->with('security')->andReturn($security);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    $security->shouldHaveReceived('info')->with('purge_started', Mockery::any());
    $security->shouldHaveReceived('info')->with('purge_placement', Mockery::on(fn (array $c) => $c['placement_id'] === $placement->id && $c['documents'] === 3));
    $security->shouldHaveReceived('info')->with('purge_run', Mockery::on(fn (array $c) => $c['purged'] === 1 && ! array_key_exists('dni', $c)));
});

it('waits notice_days after the admin notice before purging (RF-RET-03)', function () {
    [, $placement] = Retaining::fullPlacement();
    Retaining::expire($placement, now()->toImmutable()->subDays(10));
    $notNotified = Placement::factory()->create();
    Placement::query()->whereKey($notNotified->id)->update(['purge_after' => now()->subYear()->toDateString(), 'purge_notified_at' => null]);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect(Placement::query()->find($placement->id))->not->toBeNull()
        ->and(Placement::query()->find($notNotified->id))->not->toBeNull();
});

it('does not purge placements whose retention has not expired', function () {
    [, $placement] = Retaining::fullPlacement();
    Placement::query()->whereKey($placement->id)->update(['purge_notified_at' => now()->subDays(40)]);

    expect($placement->purge_after->isFuture())->toBeTrue();
    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect(Placement::query()->find($placement->id))->not->toBeNull();
});

it('deletes the student account even when E16 tables reference it (weekly_digests, data_exports cascade)', function () {
    [, $placement, $account] = Retaining::fullPlacement();
    DB::table('weekly_digests')->insert(['user_id' => $account->id, 'week_start' => '2026-11-23', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('data_exports')->insert(['user_id' => $account->id, 'kind' => 'placements', 'created_at' => now(), 'updated_at' => now()]);
    Retaining::expire($placement);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect(User::query()->find($account->id))->toBeNull()
        ->and(DB::table('weekly_digests')->where('user_id', $account->id)->count())->toBe(0)
        ->and(DB::table('data_exports')->where('user_id', $account->id)->count())->toBe(0);
});

it('keeps the student and their account while they have another placement', function () {
    [, $placement, $account] = Retaining::fullPlacement();
    $next = Placement::factory()->create([
        'student_id' => $placement->student_id,
        'academic_year_id' => AcademicYear::factory()->forYear(2030)->create()->id,
    ]);
    Retaining::expire($placement);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect(Placement::query()->find($placement->id))->toBeNull()
        ->and(Student::query()->find($placement->student_id))->not->toBeNull()
        ->and(User::query()->find($account->id))->not->toBeNull()
        ->and(Placement::query()->find($next->id))->not->toBeNull();
});

it('keeps an instructor who still has other placements, and all of them with retention.instructors = keep', function () {
    [, $placement] = Retaining::fullPlacement();
    $instructorId = (int) PlacementInstructor::query()->where('placement_id', $placement->id)->value('instructor_id');
    $other = Placement::factory()->create(['company_id' => $placement->company_id]);
    PlacementInstructor::factory()->create(['placement_id' => $other->id, 'instructor_id' => $instructorId, 'from_date' => '2026-09-01']);
    Retaining::expire($placement);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();
    expect(Instructor::query()->find($instructorId))->not->toBeNull();

    config(['dual.retention.instructors' => 'keep']);
    Retaining::expire($other);
    $this->artisan('dual:purge')->assertSuccessful();
    expect(Placement::query()->find($other->id))->toBeNull()
        ->and(Instructor::query()->find($instructorId))->not->toBeNull();
});

it('pseudonymises a natural-person company with no placement left, never deletes it (C-7)', function () {
    [, $placement] = Retaining::fullPlacement();
    $company = Company::query()->findOrFail($placement->company_id);
    $company->update(['cif' => '12345678Z', 'name' => 'Ane Autonomoa']);
    expect($company->refresh()->is_natural_person)->toBeTrue()
        ->and(Activity::query()->where('subject_type', Company::class)->where('subject_id', $company->id)->exists())->toBeTrue();
    $legal = Placement::factory()->create();
    Retaining::expire($placement);
    Retaining::expire($legal);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    $company->refresh();
    expect($company->cif)->toBe(PseudonymiseCompany::pseudonym($company->id))
        ->and($company->name)->toBe('Ane Autonomoa')
        ->and($company->pseudonymised_at)->not->toBeNull()
        ->and(Activity::query()->where('subject_type', Company::class)->where('subject_id', $company->id)->exists())->toBeFalse();

    $legalCompany = Company::query()->findOrFail($legal->company_id);
    expect($legalCompany->cif)->not->toStartWith('SEUD-')->and($legalCompany->pseudonymised_at)->toBeNull();
});

it('does not pseudonymise a natural-person company that still has placements', function () {
    $company = Company::factory()->create(['cif' => '12345678Z']);
    $old = Placement::factory()->create(['company_id' => $company->id]);
    Placement::factory()->create(['company_id' => $company->id]);
    Retaining::expire($old);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect($company->refresh()->cif)->toBe('12345678Z')->and($company->pseudonymised_at)->toBeNull();
});

it('deletes old student import runs with their rows and stored file', function () {
    $old = ImportRun::factory()->create(['kind' => ImportKind::Placements, 'stored_path' => 'old.xlsm']);
    Storage::disk('imports')->put('old.xlsm', 'x');
    ImportRow::factory()->create(['import_run_id' => $old->id, 'payload' => ['dni' => '12345678Z']]);
    ImportRun::query()->whereKey($old->id)->update(['created_at' => now()->subMonths(40)]);
    $outcomes = ImportRun::factory()->create(['kind' => ImportKind::Outcomes]);
    ImportRun::query()->whereKey($outcomes->id)->update(['created_at' => now()->subMonths(40)]);
    $recent = ImportRun::factory()->create(['kind' => ImportKind::Calendar]);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    expect(ImportRun::query()->find($old->id))->toBeNull()
        ->and(ImportRow::query()->where('import_run_id', $old->id)->count())->toBe(0)
        ->and(ImportRun::query()->find($outcomes->id))->not->toBeNull()
        ->and(ImportRun::query()->find($recent->id))->not->toBeNull();
    Storage::disk('imports')->assertMissing('old.xlsm');
});

it('fills a missing purge_after before purging (RF-RET-01)', function () {
    $placement = Placement::factory()->create();
    Placement::query()->whereKey($placement->id)->update(['purge_after' => null]);

    $this->artisan('dual:purge', ['--confirm-first-run' => true])->assertSuccessful();

    $expected = $placement->academicYear->ends_on->addYearsNoOverflow(2)->toDateString();
    expect($placement->refresh()->purge_after->toDateString())->toBe($expected);
});

it('recomputes every purge_after with --recompute-dates after changing the P-5 anchor', function () {
    $placement = Placement::factory()->create(['starts_on' => '2026-09-01', 'ends_on' => '2027-02-28']);
    config(['dual.retention.anchor' => 'placement_end']);

    $this->artisan('dual:purge', ['--recompute-dates' => true])->assertSuccessful();

    expect($placement->refresh()->purge_after->toDateString())->toBe('2029-02-28');
});

describe('companies are never deleted (RF-RET-04)', function () {
    it('the database restricts deleting a company with placements or instructors', function () {
        $placement = Placement::factory()->create();
        expect(fn () => DB::table('companies')->where('id', $placement->company_id)->delete())->toThrow(QueryException::class);

        $instructor = Instructor::factory()->create();
        expect(fn () => DB::table('companies')->where('id', $instructor->company_id)->delete())->toThrow(QueryException::class);
    });

    it('the model refuses to delete any company, even an unused one', function () {
        $company = Company::factory()->create();

        expect(fn () => $company->delete())->toThrow(CompanyDeletionForbidden::class);
        expect(Company::query()->find($company->id))->not->toBeNull();
    });

    it('the application offers no way to delete a company', function () {
        $admin = User::factory()->admin()->create();
        expect($admin->can('delete', Company::factory()->create()))->toBeFalse();
    });
});
