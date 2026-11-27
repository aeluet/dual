<?php

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Documents\Models\Document;
use App\Domain\FollowUps\Enums\FollowUpStatus;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\Event;

it('documents: view admin/own tutor/own student; upload+delete admin/own tutor (RF-DOC-02)', function () {
    $tutor = User::factory()->tutor()->create();
    $studentUser = User::factory()->student()->create();
    $admin = User::factory()->admin()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->forStudentUser($studentUser)->create();
    $document = Document::factory()->create(['placement_id' => $placement->id]);
    $stranger = User::factory()->tutor()->create();

    expect($admin->can('download', $document))->toBeTrue()
        ->and($tutor->can('download', $document))->toBeTrue()
        ->and($studentUser->can('download', $document))->toBeTrue()
        ->and($stranger->can('download', $document))->toBeFalse()
        ->and($admin->can('create', [Document::class, $placement]))->toBeTrue()
        ->and($tutor->can('create', [Document::class, $placement]))->toBeTrue()
        ->and($studentUser->can('create', [Document::class, $placement]))->toBeFalse()
        ->and($studentUser->can('delete', $document))->toBeFalse()
        ->and($tutor->can('delete', $document))->toBeTrue();
});

it('catalogue: admin all cycles, tutor only own cycles, student none (RF-CAT-04)', function () {
    $cycle = Cycle::factory()->create();
    $module = Module::factory()->create(['cycle_id' => $cycle->id]);
    $outcome = LearningOutcome::factory()->create(['module_id' => $module->id]);
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->tutor()->create();
    $student = User::factory()->student()->create();

    expect($admin->can('update', $module))->toBeTrue()
        ->and($tutor->can('update', $module))->toBeFalse()
        ->and($tutor->can('view', $outcome))->toBeFalse()
        ->and($student->can('viewAny', Module::class))->toBeFalse();

    $tutor->cycles()->attach($cycle->id, ['origin' => 'auto']);

    expect($tutor->can('update', $module))->toBeTrue()
        ->and($tutor->can('update', $outcome))->toBeTrue()
        ->and($tutor->can('import', [Module::class, $cycle]))->toBeTrue()
        ->and($admin->can('delete', $module))->toBeFalse();
});

it('follow-ups: own tutor only; closed ones must be reopened (RF-SEG-05)', function () {
    // E8: a complete placement generates its own follow-ups; this test builds one by hand.
    Event::fake([PlacementBecameComplete::class]);
    $tutor = User::factory()->tutor()->create();
    $admin = User::factory()->admin()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    $followUp = FollowUp::factory()->create(['placement_id' => $placement->id]);

    expect($tutor->can('update', $followUp))->toBeTrue()
        ->and($admin->can('view', $followUp))->toBeFalse()
        ->and($tutor->can('reopen', $followUp))->toBeFalse();

    $followUp->status = FollowUpStatus::Closed;
    $followUp->save();

    expect($tutor->can('update', $followUp))->toBeFalse()
        ->and($tutor->can('reopen', $followUp))->toBeTrue();
});

it('imports: placements/calendar admin only; outcomes also tutors of the cycle', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->tutor()->create();

    expect($admin->can('create', [ImportRun::class, ImportKind::Placements]))->toBeTrue()
        ->and($tutor->can('create', [ImportRun::class, ImportKind::Placements]))->toBeFalse()
        ->and($tutor->can('create', [ImportRun::class, ImportKind::Calendar]))->toBeFalse()
        ->and($tutor->can('create', [ImportRun::class, ImportKind::Outcomes]))->toBeTrue()
        ->and($tutor->can('viewAny', ImportRun::class))->toBeFalse();

    $run = ImportRun::factory()->create(['kind' => ImportKind::Placements, 'user_id' => $admin->id]);
    expect($tutor->can('apply', $run))->toBeFalse()->and($admin->can('apply', $run))->toBeTrue();
});

it('routes: area prefixes are role-guarded (SEC-10)', function () {
    $this->actingAs(User::factory()->tutor()->create())->get('/admin/users')->assertForbidden();
    $this->actingAs(User::factory()->student()->create())->get('/admin/users')->assertForbidden();
});
