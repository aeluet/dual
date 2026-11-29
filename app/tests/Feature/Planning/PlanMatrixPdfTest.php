<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Models\IndividualPlan;
use App\Livewire\Planning\PlanTab;
use App\Models\User;
use Livewire\Livewire;
use Tests\Support\PdfText;
use Tests\Support\Planning;

/*
| RF-PLA-08: the planning matrix as a landscape PDF, for the own tutor and the student (read only,
| active plan), never the admin (C-10). Degrees printed as numbers (UX-06), catalogue texts in Basque.
*/

/** @return array{0: User, 1: Placement, 2: IndividualPlan} */
function matrixSetup(bool $active = true): array
{
    ['cycle' => $cycle] = Planning::catalogue(2, 2);
    $tutor = Planning::tutorOf($cycle);
    $placement = Planning::placement($tutor, $cycle);
    $plan = Planning::plan($placement, $tutor, $active);

    return [$tutor, $placement, $plan];
}

it('exports the matrix as a landscape PDF with the degrees and the planned months', function () {
    [$tutor, $placement, $plan] = matrixSetup();
    $outcomes = Planning::outcomes($plan);
    Planning::closeFollowUp($placement, $tutor, 1, '2026-10-15', [$outcomes[0]->id => 4, $outcomes[1]->id => 2]);

    $response = $this->actingAs($tutor)->get(route('plan.matrix.pdf', $placement))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="banakako-plana-'.$placement->id.'.pdf"');
    $pdf = (string) $response->getContent();

    expect($pdf)->toStartWith('%PDF-')->toContain('/Lang (eu)')
        ->and($pdf)->toMatch('/\/MediaBox \[0(\.0+)? 0(\.0+)? 841\.89\d* 595\.28\d*\]/'); // A4 landscape

    $text = PdfText::text($pdf);
    if ($text === null) {
        $this->markTestSkipped('pdftotext (poppler) is not installed.');
    }
    expect($text)->toContain('Banakako plana · Jardueren plangintza / Plan individual · Planificación de actividades')
        ->toContain($placement->student->full_name)
        ->toContain('MODULUA 1')
        ->toContain('IE testua 1.1')
        ->toContain('Eginkizuna 1')
        ->toContain('4: ondo lortu da');
});

it('lets the student download the active plan only, and never the admin or another tutor', function (string $who, bool $active, int $status) {
    [$tutor, $placement] = matrixSetup($active);
    $user = match ($who) {
        'student' => tap(User::factory()->student()->create(), fn (User $u) => $placement->student->forceFill(['user_id' => $u->id])->save()),
        'admin' => User::factory()->admin()->create(),
        'other_tutor' => User::factory()->tutor()->create(),
        default => $tutor,
    };

    $this->actingAs($user)->get(route('plan.matrix.pdf', $placement))->assertStatus($status);
})->with([
    ['tutor', false, 200],
    ['student', true, 200],
    ['student', false, 403],
    ['admin', true, 403],
    ['other_tutor', true, 404],
]);

it('shows the download button in the plan tab to the tutor and the student', function () {
    [$tutor, $placement] = matrixSetup();
    $student = User::factory()->student()->create();
    $placement->student->forceFill(['user_id' => $student->id])->save();

    foreach ([$tutor, $student] as $user) {
        Livewire::actingAs($user)->test(PlanTab::class, ['placement' => $placement])
            ->assertSee(__('plan.pdf.download'))
            ->assertSeeHtml(route('plan.matrix.pdf', $placement));
    }
});
