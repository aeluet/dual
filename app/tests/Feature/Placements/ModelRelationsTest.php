<?php

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Documents\Models\Document;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Placements\Events\PlacementBecameComplete;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Shared\Rules\ValidCif;
use App\Domain\Shared\Rules\ValidDni;
use App\Domain\Shared\Security\DniHasher;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;

it('wires every phase 1 relation (data model smoke test)', function () {
    // E8: a complete placement generates its own tasks/follow-ups; this smoke test builds them by hand.
    Event::fake([PlacementBecameComplete::class]);
    $tutor = User::factory()->tutor()->create();
    $placement = Placement::factory()->tutoredBy($tutor)->create();
    PlacementPeriod::factory()->create(['placement_id' => $placement->id]);
    PlacementTutor::factory()->create(['placement_id' => $placement->id, 'user_id' => $tutor->id]);
    PlacementInstructor::factory()->create(['placement_id' => $placement->id]);
    Document::factory()->create(['placement_id' => $placement->id, 'uploaded_by' => $tutor->id]);
    $task = Task::factory()->create(['placement_id' => $placement->id, 'assignee_id' => $tutor->id]);
    $followUp = FollowUp::factory()->create(['placement_id' => $placement->id, 'task_id' => $task->id]);
    FollowUpOutcome::factory()->create(['follow_up_id' => $followUp->id]);
    Invitation::factory()->create(['placement_id' => $placement->id]);

    $loaded = Placement::query()->with([
        'student.user', 'student.placements', 'academicYear.placements', 'cycle.aliases', 'cycle.modules', 'cycle.tutors',
        'company.placements', 'company.instructors', 'tutor.tutoredPlacements', 'tutor.cycles', 'tutor.invitations', 'tutor.student',
        'periods.placement', 'tutorAssignments.tutor', 'tutorAssignments.assigner', 'tutorAssignments.placement',
        'instructorAssignments.instructor.company', 'instructorAssignments.instructor.assignments', 'instructorAssignments.changer', 'instructorAssignments.placement',
        'currentInstructorAssignment', 'documents.uploader', 'documents.placement', 'tasks.assignee', 'tasks.followUp', 'tasks.placement', 'tasks.source',
        'followUps.task', 'followUps.instructor', 'followUps.outcomes.followUp', 'followUps.placement', 'invitations.user', 'invitations.sender', 'invitations.placement',
    ])->findOrFail($placement->id);

    expect($loaded->periods)->toHaveCount(1)
        ->and($loaded->tasks->first()?->followUp?->id)->toBe($followUp->id)
        ->and($loaded->currentInstructorAssignment)->not->toBeNull()
        ->and($loaded->tutor?->tutoredPlacements)->toHaveCount(1)
        ->and($loaded->student->full_name)->toContain(', ')
        ->and($loaded->instructorAssignments->first()?->instructor->full_name)->not->toBe('')
        ->and($loaded->isFieldImported('starts_on'))->toBeFalse()
        ->and(Task::query()->pending()->count())->toBe(1);
});

it('resolves cycles by alias and outcomes by module', function () {
    $cycle = Cycle::factory()->create();
    CycleAlias::factory()->create(['cycle_id' => $cycle->id, 'alias' => 'Desarrollo De Aplicaciones Web']);
    $outcome = LearningOutcome::factory()->create();
    $row = ImportRow::factory()->create(['payload' => ['dni' => '12345678Z']]);

    expect(CycleAlias::resolve('  desarrollo de aplicaciones  WEB ')?->id)->toBe($cycle->id)
        ->and(CycleAlias::resolve('unknown'))->toBeNull()
        ->and(LearningOutcome::query()->with('module.cycle', 'module.learningOutcomes')->find($outcome->id)?->module->learningOutcomes)->toHaveCount(1)
        ->and(ImportRow::query()->with('run.user', 'run.cycle', 'run.rows', 'target')->find($row->id)?->payload['dni'])->toBe('12345678Z')
        ->and(AcademicYear::codeFor(2026))->toBe('2026-27')
        ->and(AcademicYear::query()->current(CarbonImmutable::parse('2027-02-01'))->toRawSql())->toContain('2026');
});

it('validates DNI and CIF fields with domain rules', function () {
    expect(Validator::make(['dni' => '12345678Z', 'cif' => 'B12345674'], ['dni' => [new ValidDni], 'cif' => [new ValidCif]])->passes())->toBeTrue();

    $v = Validator::make(['dni' => '12345678A', 'cif' => 'B1'], ['dni' => [new ValidDni], 'cif' => [new ValidCif]]);
    expect($v->fails())->toBeTrue()->and($v->errors()->keys())->toBe(['dni', 'cif']);
});

it('refuses to hash DNI without a key and supports raw keys', function () {
    expect((new DniHasher('raw-key'))->hash('12345678z'))->toBe(hash_hmac('sha256', '12345678Z', 'raw-key'));
    new DniHasher('');
})->throws(RuntimeException::class);

it('knows invitation states', function () {
    $invitation = Invitation::factory()->withToken('abc')->create();

    expect($invitation->matchesToken('abc'))->toBeTrue()
        ->and($invitation->isUsable())->toBeTrue()
        ->and(Invitation::query()->pending()->count())->toBe(1);
});
