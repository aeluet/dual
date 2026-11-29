<?php

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Actions\CloseEvaluation;
use App\Domain\Evaluation\Actions\CompleteEvaluation;
use App\Domain\Evaluation\Actions\ReopenEvaluation;
use App\Domain\Evaluation\Actions\SaveEvaluation;
use App\Domain\Evaluation\Actions\StartEvaluation;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Exceptions\EvaluationIncomplete;
use App\Domain\Evaluation\Exceptions\EvaluationIsClosed;
use App\Domain\Evaluation\Exceptions\EvaluationNeedsActivePlan;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Evaluation\Support\EvaluationData;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Planning\Actions\SyncPlanModules;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\EvaluationCompetencySeeder;
use Tests\Support\Evaluating;
use Tests\Support\Planning;

/*
| E13 actions (RF-EVA-01…06, §8.3, §8.4): start from the active plan, save + compute, complete,
| reopen, close with the signed ficha; tasks (RF-TAR-04) and placement status follow.
*/

function evaluationTask(int $placementId): Task
{
    return Task::query()->where('placement_id', $placementId)->where('type', 'evaluation')->firstOrFail();
}

it('starts a draft from the active plan: module snapshots in plan order and the 5 competencies, idempotently', function () {
    [$tutor, $placement] = Evaluating::setup();

    $evaluation = Evaluating::start($placement, $tutor);
    $again = Evaluating::start($placement, $tutor);

    $modules = EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->get();
    $planModules = PlanModule::query()->whereIn('id', $modules->pluck('plan_module_id'))->orderBy('position')->get();
    expect($again->id)->toBe($evaluation->id)
        ->and($evaluation->status)->toBe(EvaluationStatus::Draft)
        ->and($evaluation->tutor_id)->toBe($tutor->id)
        ->and($modules)->toHaveCount(2)
        ->and($modules->pluck('module_name_snapshot')->all())->toBe(['MODULUA 1', 'MODULUA 2'])
        ->and($modules->pluck('module_number_snapshot')->all())->toBe($planModules->pluck('module_number_snapshot')->all())
        ->and($modules->first()->planModule()->first()?->is($planModules->first()))->toBeTrue()
        ->and(EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->count())->toBe(5)
        ->and($placement->evaluation()->first()?->is($evaluation))->toBeTrue();
});

it('refuses to start without an active plan (RF-EVA-02, RF-PLA-03)', function () {
    (new EvaluationCompetencySeeder)->run();
    ['cycle' => $cycle] = Planning::catalogue(1, 1);
    $tutor = Planning::tutorOf($cycle);
    $placement = Planning::placement($tutor, $cycle);
    Planning::plan($placement, $tutor, active: false);

    Evaluating::start($placement, $tutor);
})->throws(EvaluationNeedsActivePlan::class);

it('computes and stores the §8.4 grades in integer tenths: 8,0 and 7,8,6,9,7 → 7,4 → 7,8 → 1,9', function () {
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor));

    $rows = EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->get();
    expect($evaluation->refresh()->competency_avg?->format())->toBe('7,4')
        ->and($rows[0]->outcome_grade?->format())->toBe('8,0')
        ->and($rows[0]->company_grade?->format())->toBe('7,8')
        ->and($rows[0]->module_contribution?->format())->toBe('1,9')
        ->and($rows[1]->company_grade?->format())->toBe('6,7')   // 0,7·6,5 + 0,3·7,4 = 6,77 → 6,7
        ->and($rows[1]->module_contribution?->format())->toBe('1,6') // 0,25·6,7 = 1,675 → 1,6
        ->and($evaluation->global_comment)->toBe('Oso ondo / Muy bien')
        ->and($evaluation->evaluated_on?->toDateString())->toBe('2027-02-20');
});

it('keeps a partial draft without computed values until every competency is graded (UX-03)', function () {
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor), ['8.0'], ['7', '8', null, '9', '7'], null, null);

    $rows = EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->get();
    expect($evaluation->refresh()->competency_avg)->toBeNull()
        ->and($rows[0]->outcome_grade?->format())->toBe('8,0')
        ->and($rows[0]->company_grade)->toBeNull()
        ->and($rows[1]->outcome_grade)->toBeNull()
        ->and(CompleteEvaluation::missingFor($evaluation))->toBe(['outcome_grades', 'competency_grades', 'global_comment', 'evaluated_on']);
});

it('stores the instructor in force on the evaluation date (RF-INS-03)', function () {
    [$tutor, $placement] = Evaluating::setup();
    $first = PlacementInstructor::query()->where('placement_id', $placement->id)->firstOrFail();
    $first->update(['to_date' => '2027-01-31']);
    $second = Instructor::factory()->create(['company_id' => $placement->company_id]);
    PlacementInstructor::factory()->create(['placement_id' => $placement->id, 'instructor_id' => $second->id, 'from_date' => '2027-02-01']);

    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor), date: '2027-01-15');
    expect($evaluation->instructor_id)->toBe($first->instructor_id);

    $evaluation = Evaluating::fill($evaluation, date: '2027-02-20');
    expect($evaluation->instructor_id)->toBe($second->id);
});

it('completes only a full evaluation, completes its task and leaves evaluacion_pendiente (§8.3)', function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-20'));
    [$tutor, $placement] = Evaluating::setup();
    expect($placement->refresh()->status)->toBe(PlacementStatus::EvaluationPending);

    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor), comment: '');
    expect(fn () => app(CompleteEvaluation::class)($evaluation, $tutor))
        ->toThrow(fn (EvaluationIncomplete $e) => expect($e->missing)->toBe(['global_comment']));

    $evaluation = Evaluating::fill($evaluation);
    app(CompleteEvaluation::class)($evaluation, $tutor);

    expect($evaluation->refresh()->status)->toBe(EvaluationStatus::Completed)
        ->and($evaluation->completed_at)->not->toBeNull()
        ->and($placement->refresh()->status)->toBe(PlacementStatus::InProgress)
        ->and(evaluationTask($placement->id)->status)->toBe(TaskStatus::Done);
});

it('refuses to save a completed evaluation with a grade removed; reopening puts it and its task back', function () {
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor));
    app(CompleteEvaluation::class)($evaluation, $tutor);

    expect(fn () => Evaluating::fill($evaluation->refresh(), ['8.0', '7.0'], ['7', '8', '6', '9', null]))
        ->toThrow(EvaluationIncomplete::class);
    expect(EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->whereNull('grade')->count())->toBe(0);

    app(ReopenEvaluation::class)($evaluation->refresh(), $tutor);
    expect($evaluation->refresh()->status)->toBe(EvaluationStatus::Draft)
        ->and($evaluation->completed_at)->toBeNull()
        ->and(evaluationTask($placement->id)->status)->toBe(TaskStatus::Pending);
});

it('closes with the signed ficha: placement cerrado, task done, nothing editable, the ficha cannot be deleted', function () {
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor));
    app(CompleteEvaluation::class)($evaluation, $tutor);
    $signed = Document::factory()->create(['placement_id' => $placement->id, 'type' => DocumentType::SignedEvaluation]);

    app(CloseEvaluation::class)($evaluation->refresh(), $signed, $tutor);

    expect($evaluation->refresh()->status)->toBe(EvaluationStatus::Closed)
        ->and($evaluation->signed_document_id)->toBe($signed->id)
        ->and($placement->refresh()->status)->toBe(PlacementStatus::Closed)
        ->and(evaluationTask($placement->id)->status)->toBe(TaskStatus::Done)
        ->and($tutor->can('delete', $signed))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('delete', $signed))->toBeFalse();

    expect(fn () => Evaluating::fill($evaluation))->toThrow(EvaluationIsClosed::class);
    expect(fn () => app(ReopenEvaluation::class)($evaluation, $tutor))->toThrow(EvaluationIsClosed::class);
});

it('closes only a completed evaluation and only with a signed-evaluation document of the same placement', function (string $case) {
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor));
    if ($case !== 'draft') {
        app(CompleteEvaluation::class)($evaluation, $tutor);
    }
    $document = match ($case) {
        'other type' => Document::factory()->create(['placement_id' => $placement->id, 'type' => DocumentType::Other]),
        'other placement' => Document::factory()->create(['type' => DocumentType::SignedEvaluation]),
        default => Document::factory()->create(['placement_id' => $placement->id, 'type' => DocumentType::SignedEvaluation]),
    };

    expect(fn () => app(CloseEvaluation::class)($evaluation->refresh(), $document, $tutor))->toThrow(Exception::class);
    expect($evaluation->refresh()->status)->not->toBe(EvaluationStatus::Closed);
})->with(['draft', 'other type', 'other placement']);

it('does not let the plan drop a module graded in the evaluation; ungraded draft rows follow the plan', function () {
    [$tutor, $placement] = Evaluating::setup();
    $plan = $placement->plan()->firstOrFail();
    $evaluation = Evaluating::start($placement, $tutor);
    $modules = PlanModule::query()->where('plan_id', $plan->id)->orderBy('position')->get();

    // No grade yet: removing the second module (no follow-up degrees) also removes its evaluation row.
    app(SyncPlanModules::class)($plan, [(int) $modules[0]->module_id]);
    expect(EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->count())->toBe(1);

    Evaluating::fill($evaluation, ['8.0']);
    expect(fn () => app(SyncPlanModules::class)($plan, []))
        ->toThrow(fn (PlanChangeRejected $e) => expect($e->reason)->toBe('in_evaluation'));
});

it('saves through the action with plain value objects and ignores unknown module ids', function () {
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::start($placement, $tutor);

    app(SaveEvaluation::class)($evaluation, new EvaluationData([999999 => null], [], ' ', null));

    expect($evaluation->refresh()->global_comment)->toBeNull()
        ->and(app(StartEvaluation::class)($placement, $tutor)->id)->toBe($evaluation->id);
});
