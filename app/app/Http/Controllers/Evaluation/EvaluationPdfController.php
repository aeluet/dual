<?php

namespace App\Http\Controllers\Evaluation;

use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Domain\Placements\Models\Placement;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * RF-EVA-07: the official bilingual ficha (3 sheets) of a placement's final evaluation, to print and
 * sign by instructor and tutor. Own tutor only (EvaluationPolicy::downloadPdf; C-10: never the admin
 * on screen). B7: a placement the user cannot see answers 404. Every download is logged (SEC-21).
 */
class EvaluationPdfController extends Controller
{
    public function __invoke(Request $request, string $placement, PdfRenderer $renderer): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless((bool) config('dual.features.evaluation'), 404);
        $placement = Placement::visibleTo($user)->findOrFail((int) $placement);
        $evaluation = Evaluation::query()->where('placement_id', $placement->id)->firstOrFail();
        Gate::authorize('downloadPdf', $evaluation);

        SecurityLog::event('evaluation_pdf_downloaded', [
            'evaluation_id' => $evaluation->id,
            'placement_id' => $placement->id,
        ]);

        $title = __('evaluation.pdf.document_title', [], 'eu').' / '.__('evaluation.pdf.document_title', [], 'es');

        return $renderer->download(
            new PdfDocument('pdf.evaluation.ficha', ['ficha' => EvaluationFicha::fromEvaluation($evaluation)], $title, 'eu', subject: $placement->academicYear()->value('code')),
            EvaluationFicha::fileName($evaluation),
        );
    }
}
