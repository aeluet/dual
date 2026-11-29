<?php

namespace App\Http\Controllers\Dev;

use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Http\Response;

/**
 * S0-4 spike (ADR-0007): sheets 1 and 3 of the bilingual evaluation ficha with fictitious data.
 * Local environment only (routes/dev.php is mounted only when app()->isLocal()).
 */
final class EvaluationPdfSampleController
{
    public function __invoke(PdfRenderer $renderer): Response
    {
        $title = __('evaluation.pdf.document_title', [], 'eu').' / '.__('evaluation.pdf.document_title', [], 'es');

        return $renderer->inline(
            new PdfDocument('pdf.evaluation.ficha', ['ficha' => EvaluationFicha::sample()], $title, 'eu', subject: 'S0-4 sample'),
            'ebaluazio-fitxa-adibidea.pdf',
        );
    }
}
