<?php

use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Exceptions\EvaluationIsClosed;
use App\Domain\Evaluation\Exceptions\EvaluationNeedsSignedFicha;
use App\Domain\Evaluation\Exceptions\InvalidEvaluationTransition;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Evaluation\Support\GradeCalculator;
use App\Domain\Shared\ValueObjects\Grade;
use Database\Seeders\EvaluationCompetencySeeder;

/*
| M8 models (RF-EVA-03, RF-EVA-06, §5): seeder of the 5 competencies, grade casts in tenths,
| state machine and the "closed is never edited" guard.
*/

it('seeds the 5 competencies of the ficha with bilingual descriptors per band, idempotently', function () {
    $this->seed(EvaluationCompetencySeeder::class);
    $this->seed(EvaluationCompetencySeeder::class);

    $competencies = EvaluationCompetency::query()->ordered()->get();

    expect($competencies)->toHaveCount(5)
        ->and($competencies->pluck('key')->all())->toBe(['initiative', 'method', 'adaptation', 'involvement', 'teamwork'])
        ->and($competencies->pluck('name_es')->all())->toBe([
            'Iniciativa', 'Desarrollo metódico del trabajo, organización y orden',
            'Capacidad de adaptación al cambio (organizativos, tecnológicos…)', 'Implicación y responsabilidad', 'Trabajo en equipo',
        ]);

    foreach ($competencies as $competency) {
        expect($competency->descriptors)->toHaveCount(5)
            ->and(array_map(fn (array $b) => [$b['min'], $b['max']], $competency->descriptors))
            ->toBe([[0, 2], [3, 4], [5, 7], [8, 9], [10, 10]]);
    }

    $initiative = $competencies->first();
    expect($initiative->descriptorFor(Grade::fromDecimal('0'), 'es'))->toBe('Ante los problemas no toma decisiones')
        ->and($initiative->descriptorFor(Grade::fromDecimal('7.9'), 'eu'))->toBe('Zerbait eskatzen zaionean laguntzeko jarrera azaltzen du')
        ->and($initiative->descriptorFor(Grade::fromDecimal('10'), 'es'))->toBe('Es ejemplar ante problemas')
        ->and($initiative->name('eu'))->toBe('Ekimena');
});

it('stores grades as DECIMAL(3,1) and reads them back as exact tenths', function () {
    $evaluation = Evaluation::factory()->create(['competency_avg' => Grade::fromDecimal('7.4')]);
    $calc = app(GradeCalculator::class);
    $result = $calc->module(Grade::fromDecimal('8.0'), Grade::fromDecimal('7.4'));

    $row = EvaluationModuleGrade::factory()->create([
        'evaluation_id' => $evaluation->id,
        'outcome_grade' => $result->outcomeGrade,
        'company_grade' => $result->companyGrade,
        'module_contribution' => $result->contribution,
    ])->fresh();

    expect($evaluation->fresh()->competency_avg?->tenths)->toBe(74)
        ->and($row->outcome_grade?->tenths)->toBe(80)
        ->and($row->company_grade?->tenths)->toBe(78)
        ->and($row->module_contribution?->toDecimalString())->toBe('1.9');

    // C-11 switched to two decimals: same column, the stored 1,90 now reads with 2 decimals.
    config(['dual.grading.contribution_mode' => 'two_decimals']);
    expect($row->fresh()->module_contribution?->toDecimalString())->toBe('1.90');
});

it('keeps a snapshot of the module name and number', function () {
    $row = EvaluationModuleGrade::factory()->create(['module_number_snapshot' => 612, 'module_name_snapshot' => 'Web ingurunean garatzea']);

    expect($row->fresh()->module_name_snapshot)->toBe('Web ingurunean garatzea')
        ->and($row->fresh()->module_number_snapshot)->toBe(612);
});

it('walks draft → completed → closed and stamps the dates', function () {
    $evaluation = Evaluation::factory()->closed()->create();

    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Closed)
        ->and($evaluation->fresh()->completed_at)->not->toBeNull()
        ->and($evaluation->fresh()->closed_at)->not->toBeNull()
        ->and($evaluation->fresh()->signed_document_id)->not->toBeNull();
});

it('does not allow status as mass assignment nor creating an evaluation that is not a draft', function () {
    $evaluation = Evaluation::factory()->create(['status' => 'closed']);
    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Draft);

    $other = Evaluation::factory()->make();
    $other->status = EvaluationStatus::Completed;
    $other->save();
})->throws(InvalidEvaluationTransition::class);

it('rejects skipping a state', function () {
    $evaluation = Evaluation::factory()->create();
    $evaluation->status = EvaluationStatus::Closed;
    $evaluation->save();
})->throws(InvalidEvaluationTransition::class);

it('lets a completed evaluation go back to draft', function () {
    $evaluation = Evaluation::factory()->completed()->create();
    $evaluation->status = EvaluationStatus::Draft;
    $evaluation->save();

    expect($evaluation->fresh()->status)->toBe(EvaluationStatus::Draft)
        ->and($evaluation->fresh()->completed_at)->toBeNull();
});

it('needs the signed ficha to close (RF-EVA-06)', function () {
    $evaluation = Evaluation::factory()->completed()->create();
    $evaluation->status = EvaluationStatus::Closed;
    $evaluation->save();
})->throws(EvaluationNeedsSignedFicha::class);

it('never edits a closed evaluation', function () {
    $evaluation = Evaluation::factory()->closed()->create();
    $evaluation->global_comment = 'Aldaketa';
    $evaluation->save();
})->throws(EvaluationIsClosed::class);

it('never reopens or deletes a closed evaluation', function () {
    $evaluation = Evaluation::factory()->closed()->create();

    expect(function () use ($evaluation) {
        $evaluation->status = EvaluationStatus::Draft;
        $evaluation->save();
    })->toThrow(EvaluationIsClosed::class)
        ->and(fn () => $evaluation->fresh()?->delete())->toThrow(EvaluationIsClosed::class);
});

it('freezes the grade rows of a closed evaluation', function () {
    $this->seed(EvaluationCompetencySeeder::class);
    $evaluation = Evaluation::factory()->create();
    $moduleGrade = EvaluationModuleGrade::factory()->create(['evaluation_id' => $evaluation->id, 'outcome_grade' => '8']);
    $competencyGrade = EvaluationCompetencyGrade::factory()->create([
        'evaluation_id' => $evaluation->id,
        'evaluation_competency_id' => EvaluationCompetency::query()->value('id'),
        'grade' => '7',
    ]);

    $evaluation->status = EvaluationStatus::Completed;
    $evaluation->save();
    $moduleGrade->update(['outcome_grade' => '9']); // still editable while completed
    expect($moduleGrade->fresh()?->outcome_grade?->tenths)->toBe(90);

    $evaluation->signed_document_id = Document::factory()->create(['placement_id' => $evaluation->placement_id])->id;
    $evaluation->status = EvaluationStatus::Closed;
    $evaluation->save();

    expect(fn () => $moduleGrade->update(['outcome_grade' => '5']))->toThrow(EvaluationIsClosed::class)
        ->and(fn () => $competencyGrade->update(['grade' => '5']))->toThrow(EvaluationIsClosed::class)
        ->and(fn () => $competencyGrade->delete())->toThrow(EvaluationIsClosed::class)
        ->and(fn () => EvaluationModuleGrade::factory()->create(['evaluation_id' => $evaluation->id]))->toThrow(EvaluationIsClosed::class);
});
