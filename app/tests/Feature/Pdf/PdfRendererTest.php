<?php

use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Http\Controllers\Dev\EvaluationPdfSampleController;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfLanguage;
use App\Support\Pdf\PdfRenderer;
use Database\Seeders\EvaluationCompetencySeeder;
use Illuminate\Support\Facades\Route;

/*
| S0-4 / ADR-0007: dompdf + Carlito. The PDF must carry title and language, embed Carlito and keep
| selectable text with Basque/Spanish characters (spec §10.2). pdftotext (poppler) is used when
| installed (brew install poppler / apt install poppler-utils); the structural checks always run.
*/

function samplePdf(string $lang = 'eu'): string
{
    test()->seed(EvaluationCompetencySeeder::class);

    return app(PdfRenderer::class)->render(new PdfDocument(
        'pdf.evaluation.ficha',
        ['ficha' => EvaluationFicha::sample()],
        'Ebaluazio fitxa / Ficha de evaluación',
        $lang,
    ));
}

/** Every in-use xref entry must point at "<n> 0 obj" and startxref at "xref". */
function assertValidXref(string $pdf): void
{
    expect(preg_match('/startxref\n(\d+)\n%%EOF\s*$/', $pdf, $s))->toBe(1)
        ->and(substr($pdf, (int) $s[1], 4))->toBe('xref');

    preg_match('/\nxref\n(\d+) (\d+)\n/', $pdf, $m, PREG_OFFSET_CAPTURE);
    $start = $m[0][1] + strlen($m[0][0]);
    for ($i = 0; $i < (int) $m[2][0]; $i++) {
        $entry = substr($pdf, $start + $i * 20, 20);
        if (str_contains($entry, ' n')) {
            $offset = (int) substr($entry, 0, 10);
            expect(substr($pdf, $offset, strlen($i.' 0 obj')))->toBe($i.' 0 obj');
        }
    }
}

it('renders the evaluation ficha with title, language, Carlito embedded and a valid structure', function () {
    $pdf = samplePdf();

    expect($pdf)->toStartWith('%PDF-')
        ->and($pdf)->toContain('/Lang (eu)')
        ->and($pdf)->toContain('/Title')
        ->and($pdf)->toMatch('/\/BaseFont \/[A-Z]{6}\+Carlito-Regular/')
        ->and($pdf)->toMatch('/\/BaseFont \/[A-Z]{6}\+Carlito-Bold/')
        ->and($pdf)->toContain('/FontFile2')
        ->and($pdf)->not->toContain('/JavaScript');

    assertValidXref($pdf);
});

it('keeps the text selectable, with accents and ñ (pdftotext)', function () {
    $pdftotext = trim((string) shell_exec('command -v pdftotext'));
    if ($pdftotext === '') {
        $this->markTestSkipped('pdftotext (poppler) is not installed.');
    }

    $file = tempnam(sys_get_temp_dir(), 'dual-pdf');
    file_put_contents($file, samplePdf());
    // Cell text wraps: compare with whitespace collapsed.
    $text = (string) preg_replace('/\s+/u', ' ', (string) shell_exec(escapeshellarg($pdftotext).' -enc UTF-8 '.escapeshellarg($file).' - 2>&1'));
    $info = (string) shell_exec('pdfinfo '.escapeshellarg($file).' 2>&1');
    unlink($file);

    expect($text)->toContain('Iñaki')
        ->toContain('Muñoz Ibáñez')
        ->toContain('Ñabarra Ingeniería')
        ->toContain('Ikaslearen datuak / Identificación del alumno o alumna')
        ->toContain('Ekimena')
        ->toContain('no toma decisiones')       // band descriptor (it wraps inside its cell)
        ->toContain('7,8')                     // spec §8.4 example: company grade
        ->toContain('1,9')                     // and its 25 % contribution (C-11 truncate)
        ->toContain('Agirrebide 2')
        ->not->toContain('Syntax Error')
        ->and($info)->toContain('Ebaluazio fitxa / Ficha de evaluación')
        ->and($info)->toContain('Pages:           4'); // 3 sheets on 4 A4 pages, as the Excel prints them (sheet 3 spans two)
});

it('sets the language of the document from PdfDocument', function () {
    expect(samplePdf('es'))->toContain('/Lang (es)');
});

it('does not inject /Lang twice nor touch a PDF without catalogue', function () {
    $pdf = samplePdf();

    expect(PdfLanguage::inject($pdf, 'es'))->toBe($pdf)
        ->and(PdfLanguage::inject('not a pdf', 'eu'))->toBe('not a pdf');
});

it('rejects an invalid language tag or orientation', function (array $args) {
    new PdfDocument('pdf.evaluation.ficha', [], 'x', ...$args);
})->throws(InvalidArgumentException::class)->with([[['lang' => 'eu"']], [['lang' => 'eu', 'orientation' => 'diagonal']]]);

it('serves the S0-4 sample inline as a private PDF (controller of /dev/pdf/evaluation-sample)', function () {
    $this->seed(EvaluationCompetencySeeder::class);
    $response = app(EvaluationPdfSampleController::class)(app(PdfRenderer::class));

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toBe('inline; filename="ebaluazio-fitxa-adibidea.pdf"')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $response->getContent())->toStartWith('%PDF-');
});

it('only registers the dev PDF route in the local environment', function () {
    expect(Route::has('dev.pdf.evaluation-sample'))->toBeFalse();
    $this->get('/dev/pdf/evaluation-sample')->assertNotFound();
});
