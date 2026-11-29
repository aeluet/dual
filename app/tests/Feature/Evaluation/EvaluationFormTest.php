<?php

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Models\PlanOutcome;
use App\Livewire\Evaluation\Form;
use App\Livewire\Placements\Show;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\EvaluationCompetencySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Evaluating;
use Tests\Support\Planning;

/*
| E13 screen: the "Evaluación" tab (RF-EVA-01…08, UX-03/04): start, draft with live calculation,
| complete, reopen, close with the signed ficha in a confirmation dialog. Own tutor only (C-10).
*/

beforeEach(function () {
    Storage::fake('documents');
    $this->travelTo(CarbonImmutable::parse('2027-02-20 10:00'));
});

/** @return array{0: User, 1: Placement, 2: array<int, string>, 3: array<int, string>} */
function formSetup(): array
{
    [$tutor, $placement] = Evaluating::setup();
    Evaluating::start($placement, $tutor);
    $evaluation = Evaluation::query()->where('placement_id', $placement->id)->firstOrFail();
    $modules = EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->pluck('plan_module_id')->all();
    $competencies = EvaluationCompetency::query()->ordered()->pluck('id')->all();

    return [$tutor, $placement, $modules, $competencies];
}

function signedPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('fitxa-sinatua.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n");
}

it('shows the evaluation tab to the own tutor and starts a draft from the active plan', function () {
    [$tutor, $placement] = Evaluating::setup();

    Livewire::actingAs($tutor)->test(Show::class, ['placement' => $placement])
        ->assertSee(__('placements.tabs.evaluation'))
        ->assertSeeLivewire(Form::class);

    Livewire::actingAs($tutor)->test(Form::class, ['placement' => $placement])
        ->assertSee(__('evaluation.form.start'))
        ->call('start')
        ->assertHasNoErrors()
        ->assertSee('MODULUA 1')
        ->assertSee('Ekimena')
        ->assertSee('Iniciativa')
        ->assertSee('Jon Ibarra Zubiaurre')                       // sheet 1: instructor in force
        ->assertSee(__('evaluation.scale.8'))                     // RF-EVA-02 scale
        ->assertSee('Ante los problemas no toma decisiones');     // RF-EVA-03 bilingual descriptors

    expect(Evaluation::query()->where('placement_id', $placement->id)->value('status'))->toBe(EvaluationStatus::Draft);
});

it('asks for an active plan before starting', function () {
    (new EvaluationCompetencySeeder)->run();
    ['cycle' => $cycle] = Planning::catalogue(1, 1);
    $tutor = Planning::tutorOf($cycle);
    $placement = Planning::placement($tutor, $cycle);

    Livewire::actingAs($tutor)->test(Form::class, ['placement' => $placement])
        ->assertSee(__('evaluation.form.needs_plan'))
        ->assertDontSee(__('evaluation.form.start'))
        ->call('start')
        ->assertHasErrors('evaluation');
});

it('calculates live while typing and saves the draft (RF-EVA-04, UX-03)', function () {
    [$tutor, $placement, $modules, $competencies] = formSetup();

    $component = Livewire::actingAs($tutor)->test(Form::class, ['placement' => $placement])
        ->set("outcomes.{$modules[0]}", '8');
    foreach (['7', '8', '6', '9', '7'] as $i => $grade) {
        $component->set("competencies.{$competencies[$i]}", $grade);
    }

    $component->assertSeeHtml('data-average>7,4<')
        ->assertSeeHtml('data-company>7,8<')
        ->assertSeeHtml('data-contribution>1,9<')
        ->call('save')
        ->assertHasNoErrors();

    $row = EvaluationModuleGrade::query()->where('plan_module_id', $modules[0])->firstOrFail();
    expect($row->company_grade?->format())->toBe('7,8')
        ->and(Evaluation::query()->where('placement_id', $placement->id)->firstOrFail()->competency_avg?->format())->toBe('7,4');
});

it('rejects grades that are not 0–10 with one decimal', function (string $value) {
    [$tutor, $placement, $modules] = formSetup();

    Livewire::actingAs($tutor)->test(Form::class, ['placement' => $placement])
        ->set("outcomes.{$modules[0]}", $value)
        ->call('save')
        ->assertHasErrors("outcomes.{$modules[0]}");
})->with(['11', '-1', '7,55', 'abc', '10,5']);

it('completes, reopens and closes with the signed ficha uploaded in the dialog (RF-EVA-06, UX-04)', function () {
    [$tutor, $placement, $modules, $competencies] = formSetup();
    $component = Livewire::actingAs($tutor)->test(Form::class, ['placement' => $placement]);

    $component->call('complete')->assertHasErrors(["outcomes.{$modules[0]}", 'global_comment', 'evaluated_on']);

    $component->set("outcomes.{$modules[0]}", '8,0')->set("outcomes.{$modules[1]}", '6,5');
    foreach (['7', '8', '6', '9', '7'] as $i => $grade) {
        $component->set("competencies.{$competencies[$i]}", $grade);
    }
    $component->set('global_comment', 'Oso ondo')->set('evaluated_on', '2027-02-20')
        ->call('complete')->assertHasNoErrors()
        ->assertSee(__('evaluation.form.completed_notice'));
    $evaluation = Evaluation::query()->where('placement_id', $placement->id)->firstOrFail();
    expect($evaluation->status)->toBe(EvaluationStatus::Completed);

    $component->call('reopen');
    expect($evaluation->refresh()->status)->toBe(EvaluationStatus::Draft);
    $component->call('complete')->assertHasNoErrors();

    $component->call('askClose')->assertDispatched('dialog-open', id: 'close-evaluation')
        ->call('close')->assertHasErrors('signed');
    expect($evaluation->refresh()->status)->toBe(EvaluationStatus::Completed);

    $this->travelBack(); // Livewire's temporary upload file names carry real timestamps
    $component->set('signed', signedPdf())->call('close')->assertHasNoErrors()
        ->assertDispatched('dialog-close', id: 'close-evaluation')
        ->assertSee(__('evaluation.form.closed_notice', ['date' => format_datetime($evaluation->refresh()->closed_at)]));

    $document = Document::query()->where('placement_id', $placement->id)->where('type', DocumentType::SignedEvaluation->value)->firstOrFail();
    expect($evaluation->status)->toBe(EvaluationStatus::Closed)
        ->and($evaluation->signed_document_id)->toBe($document->id)
        ->and($placement->refresh()->status)->toBe(PlacementStatus::Closed);

    // Closed: read only; the actions are refused.
    $component->call('save')->assertForbidden();
});

it('shows the follow-up degrees of each IE as a reference (RF-EVA-08)', function () {
    [$tutor, $placement] = Evaluating::setup();
    $plan = $placement->plan()->firstOrFail();
    $outcomes = Planning::outcomes($plan);
    Planning::closeFollowUp($placement, $tutor, 1, '2026-10-15', [$outcomes[0]->id => 4]);
    Evaluating::start($placement, $tutor);

    Livewire::actingAs($tutor)->test(Form::class, ['placement' => $placement])
        ->assertSee(__('evaluation.form.reference'))
        ->assertSee(PlanOutcome::query()->findOrFail($outcomes[0]->id)->text_snapshot)
        ->assertSeeHtml('</span>4</span>');
});

it('is never mounted for the admin (C-10), a foreign tutor or the student', function (string $who) {
    [$tutor, $placement] = formSetup();
    $user = match ($who) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => tap(User::factory()->student()->create(), fn (User $u) => $placement->student->forceFill(['user_id' => $u->id])->save()),
    };

    Livewire::actingAs($user)->test(Form::class, ['placement' => $placement])->assertForbidden();
})->with(['admin', 'tutor', 'student']);

it('hides the evaluation tab from the admin and when the feature is off', function () {
    [$tutor, $placement] = formSetup();

    Livewire::actingAs(User::factory()->admin()->create())->test(Show::class, ['placement' => $placement])
        ->assertDontSeeLivewire(Form::class);

    config(['dual.features.evaluation' => false]);
    Livewire::actingAs($tutor)->test(Show::class, ['placement' => $placement])
        ->assertDontSeeLivewire(Form::class);
});
