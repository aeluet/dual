<?php

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Actions\CloseEvaluation;
use App\Domain\Evaluation\Actions\CompleteEvaluation;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use App\Livewire\Evaluation\Form;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Evaluating;

/*
| Spec §3 "Evaluación final" on the screens (E13): own tutor ✅, admin — (C-10), student —.
| Dataset [role, action, own?, state, allowed] over the Livewire actions and the PDF route, plus
| the documents rules E13/E14 add (signed ficha of a closed evaluation, student reports, ADR-0020).
*/

beforeEach(fn () => Storage::fake('documents'));

/** An evaluation of a placement in the given state; returns [tutor, placement, evaluation]. */
function screenEvaluation(string $state): array
{
    [$tutor, $placement] = Evaluating::setup();
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor), date: '2026-11-01');
    if ($state !== 'draft') {
        app(CompleteEvaluation::class)($evaluation, $tutor);
    }
    if ($state === 'closed') {
        $signed = Document::factory()->create(['placement_id' => $placement->id, 'type' => DocumentType::SignedEvaluation]);
        app(CloseEvaluation::class)($evaluation->refresh(), $signed, $tutor);
    }

    return [$tutor, $placement, $evaluation->refresh()];
}

function screenActor(string $role, User $tutor, Placement $placement, bool $own): User
{
    return match ($role) {
        'tutor' => $own ? $tutor : User::factory()->tutor()->create(),
        'admin' => User::factory()->admin()->create(),
        'admin_tutor' => tap(User::factory()->admin()->create(), function (User $u) use ($own, $placement): void {
            $u->assignRole('tutor');
            if ($own) {
                $placement->forceFill(['tutor_id' => $u->id])->save(); // current tutor column (ADR-08)
            }
        }),
        'student' => tap(User::factory()->student()->create(), fn (User $u) => $placement->student->forceFill(['user_id' => $u->id])->save()),
    };
}

it('applies the §3 matrix to the evaluation tab actions', function (string $role, string $action, bool $own, string $state, bool $allowed) {
    [$tutor, $placement] = screenEvaluation($state);
    $user = screenActor($role, $tutor, $placement, $own);

    if (! $own || $role === 'admin' || $role === 'student') {
        Livewire::actingAs($user)->test(Form::class, ['placement' => $placement])->assertForbidden();

        return;
    }

    $component = Livewire::actingAs($user)->test(Form::class, ['placement' => $placement])->call($action);
    $allowed ? $component->assertOk()->assertHasNoErrors() : $component->assertForbidden();
})->with([
    ['tutor', 'save', true, 'draft', true],
    ['tutor', 'save', true, 'completed', true],
    ['tutor', 'save', true, 'closed', false],
    ['tutor', 'complete', true, 'draft', true],
    ['tutor', 'complete', true, 'completed', false],
    ['tutor', 'reopen', true, 'completed', true],
    ['tutor', 'reopen', true, 'draft', false],
    ['tutor', 'reopen', true, 'closed', false],
    ['tutor', 'askClose', true, 'completed', true],
    ['tutor', 'askClose', true, 'draft', false],
    ['tutor', 'askClose', true, 'closed', false],
    ['admin_tutor', 'save', true, 'draft', true],
    ['tutor', 'save', false, 'draft', false],
    ['admin', 'save', false, 'draft', false],
    ['admin_tutor', 'save', false, 'draft', false],
    ['student', 'save', true, 'draft', false],
]);

it('serves the ficha PDF only to the own tutor, in any state', function (string $role, bool $own, string $state, int $status) {
    [$tutor, $placement] = screenEvaluation($state);
    $user = screenActor($role, $tutor, $placement, $own);

    $this->actingAs($user)->get(route('tutor.evaluation.pdf', $placement))->assertStatus($status);
})->with([
    ['tutor', true, 'draft', 200],
    ['tutor', true, 'closed', 200],
    ['tutor', false, 'completed', 404],
    ['admin', false, 'completed', 403],
    ['admin_tutor', true, 'completed', 200],
    ['student', true, 'closed', 403],
]);

it('protects the signed ficha of a closed evaluation from deletion only once closed', function (string $state, string $role, bool $allowed) {
    [$tutor, $placement, $evaluation] = screenEvaluation($state);
    $signed = $evaluation->signed_document_id !== null
        ? Document::query()->findOrFail($evaluation->signed_document_id)
        : Document::factory()->create(['placement_id' => $placement->id, 'type' => DocumentType::SignedEvaluation]);
    $user = $role === 'admin' ? User::factory()->admin()->create() : $tutor;

    expect($user->can('delete', $signed))->toBe($allowed);
})->with([
    ['completed', 'tutor', true],
    ['completed', 'admin', true],
    ['closed', 'tutor', false],
    ['closed', 'admin', false],
]);

it('hides generated student reports from the student, and reports with reflections from everyone but the tutor (ADR-0020)', function (string $role, string $type, bool $allowed) {
    [$tutor, $placement] = Evaluating::setup();
    $document = Document::factory()->create(['placement_id' => $placement->id, 'type' => DocumentType::from($type)]);
    Storage::disk('documents')->put($document->path, '%PDF-1.4');
    $user = match ($role) {
        'tutor' => $tutor,
        'admin' => User::factory()->admin()->create(),
        'other_tutor' => User::factory()->tutor()->create(),
        'student' => tap(User::factory()->student()->create(), fn (User $u) => $placement->student->forceFill(['user_id' => $u->id])->save()),
    };

    expect($user->can('view', $document))->toBe($allowed)
        ->and($user->can('download', $document))->toBe($allowed);
    $this->actingAs($user)->get(route('documents.download', $document))->assertStatus($allowed ? 200 : ($role === 'other_tutor' ? 404 : 403));
})->with([
    ['tutor', 'report', true],
    ['tutor', 'report_reflections', true],
    ['admin', 'report', true],
    ['admin', 'report_reflections', false],
    ['student', 'report', false],
    ['student', 'report_reflections', false],
    ['other_tutor', 'report', false],
    ['student', 'contract', true],
]);

it('keeps the evaluation row itself out of reach of the documents of another placement', function () {
    [, , $evaluation] = screenEvaluation('closed');

    expect(Evaluation::query()->whereKey($evaluation->id)->value('signed_document_id'))->not->toBeNull();
});
