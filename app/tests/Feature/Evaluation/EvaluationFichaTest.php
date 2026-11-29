<?php

use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\Support\Evaluating;

/*
| RF-EVA-07: EvaluationFicha::fromEvaluation() (sheet 1 from the placement, stored grades) and the
| official 3-sheet PDF served to the own tutor, logged in the security log (SEC-21).
*/

function pdfText(string $pdf): ?string
{
    $pdftotext = trim((string) shell_exec('command -v pdftotext'));
    if ($pdftotext === '') {
        return null;
    }
    $file = tempnam(sys_get_temp_dir(), 'dual-pdf');
    file_put_contents($file, $pdf);
    $text = (string) preg_replace('/\s+/u', ' ', (string) shell_exec(escapeshellarg($pdftotext).' -enc UTF-8 '.escapeshellarg($file).' - 2>&1'));
    unlink($file);

    return $text;
}

function pdfPages(string $pdf): ?int
{
    if (trim((string) shell_exec('command -v pdfinfo')) === '') {
        return null;
    }
    $file = tempnam(sys_get_temp_dir(), 'dual-pdf');
    file_put_contents($file, $pdf);
    $info = (string) shell_exec('pdfinfo '.escapeshellarg($file).' 2>&1');
    unlink($file);

    return preg_match('/Pages:\s+(\d+)/', $info, $m) === 1 ? (int) $m[1] : null;
}

it('builds the ficha from the evaluation: sheet 1 from the placement, stored grades in plan order', function () {
    [$tutor, $placement] = Evaluating::setup();
    $placement->student->update(['first_name' => 'Iñaki', 'last_name_1' => 'Muñoz', 'last_name_2' => 'Ibáñez']);
    $evaluation = Evaluating::fill(Evaluating::start($placement, $tutor));

    $ficha = EvaluationFicha::fromEvaluation($evaluation->refresh());

    expect($ficha->studentFirstName)->toBe('Iñaki')
        ->and($ficha->studentLastNames)->toBe('Muñoz Ibáñez')
        ->and($ficha->studentDni)->toBe($placement->student->dni)
        ->and($ficha->companyName)->toBe($placement->company->name)
        ->and($ficha->cycleName)->toBe($placement->cycle->name_eu)
        ->and($ficha->academicYear)->toBe($placement->academicYear->code)
        ->and($ficha->instructor['full_name'])->toBe('Jon Ibarra Zubiaurre')
        ->and($ficha->tutor['full_name'])->toBe($tutor->name)
        ->and($ficha->tutor['email'])->toBe($tutor->email)
        ->and($ficha->competencyAverage?->format())->toBe('7,4')
        ->and(array_column($ficha->modules, 'name'))->toBe(['MODULUA 1', 'MODULUA 2'])
        ->and($ficha->modules[0]['outcome']?->format())->toBe('8,0')
        ->and($ficha->modules[0]['company']?->format())->toBe('7,8')
        ->and($ficha->modules[0]['contribution']?->format())->toBe('1,9')
        ->and(array_map(fn (array $c) => $c['grade']?->format(), $ficha->competencies))->toBe(['7,0', '8,0', '6,0', '9,0', '7,0'])
        ->and($ficha->globalComment)->toBe('Oso ondo / Muy bien')
        ->and($ficha->evaluatedOn?->toDateString())->toBe('2027-02-20')
        ->and($ficha->isSample)->toBeFalse()
        ->and(EvaluationFicha::fileName($evaluation))->toBe('ebaluazio-fitxa-'.$placement->id.'.pdf');
});

it('downloads the official bilingual PDF (3 sheets, selectable text with accents) and logs it', function () {
    [$tutor, $placement] = Evaluating::setup();
    $placement->student->update(['first_name' => 'Iñaki', 'last_name_1' => 'Muñoz', 'last_name_2' => 'Ibáñez']);
    Evaluating::fill(Evaluating::start($placement, $tutor));
    $security = Mockery::spy(LoggerInterface::class);
    Log::shouldReceive('channel')->andReturn($security);

    $response = $this->actingAs($tutor)->get(route('tutor.evaluation.pdf', $placement))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="ebaluazio-fitxa-'.$placement->id.'.pdf"');
    $pdf = (string) $response->getContent();

    expect($pdf)->toStartWith('%PDF-')->toContain('/Lang (eu)')->toContain('/Title');
    $security->shouldHaveReceived('info')->with('evaluation_pdf_downloaded', Mockery::on(
        fn (array $context): bool => $context['placement_id'] === $placement->id && ! array_key_exists('dni', $context),
    ))->once();

    $text = pdfText($pdf);
    if ($text === null) {
        $this->markTestSkipped('pdftotext (poppler) is not installed.');
    }
    expect($text)->toContain('Iñaki')
        ->toContain('Muñoz Ibáñez')
        ->toContain('Ebaluazio fitxa / Ficha de evaluación')
        ->toContain('1. orria / Hoja 1')
        ->toContain('2. orria / Hoja 2')
        ->toContain('3. orria / Hoja 3')
        ->toContain('Moduluen ikaskuntza-emaitzen ebaluazioa / Evaluación de los resultados de aprendizaje de los módulos')
        ->toContain('Beste pertsona batzuei irakasteko gai da / Es capaz de formar a otras personas')
        ->toContain('MODULUA 1')
        ->toContain('Jon Ibarra Zubiaurre')
        ->toContain('7,8')
        ->toContain('1,9');
    expect(pdfPages($pdf))->toBe(4); // 3 sheets on 4 A4 pages, as the Excel prints them (sheet 3 spans two)
});

it('answers 404 for a placement the tutor does not see and when there is no evaluation yet', function () {
    [$tutor, $placement] = Evaluating::setup();
    $other = User::factory()->tutor()->create();

    $this->actingAs($other)->get(route('tutor.evaluation.pdf', $placement))->assertNotFound();
    $this->actingAs($tutor)->get(route('tutor.evaluation.pdf', $placement))->assertNotFound();
});

it('is not reachable by the admin (C-10) nor by the student', function (string $role) {
    [$tutor, $placement] = Evaluating::setup();
    Evaluating::start($placement, $tutor);
    $user = match ($role) {
        'admin' => User::factory()->admin()->create(),
        default => tap(User::factory()->student()->create(), fn (User $u) => Student::query()->whereKey($placement->student_id)->update(['user_id' => $u->id])),
    };

    $this->actingAs($user)->get(route('tutor.evaluation.pdf', $placement))->assertForbidden();
})->with(['admin', 'student']);

it('hides the PDF route behind features.evaluation', function () {
    [$tutor, $placement] = Evaluating::setup();
    Evaluating::start($placement, $tutor);
    config(['dual.features.evaluation' => false]);

    $this->actingAs($tutor)->get(route('tutor.evaluation.pdf', $placement))->assertNotFound();
});
