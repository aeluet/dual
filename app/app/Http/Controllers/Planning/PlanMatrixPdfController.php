<?php

namespace App\Http\Controllers\Planning;

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Models\IndividualPlan;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * RF-PLA-08: the planning matrix of a placement's individual plan as a landscape PDF.
 * Who: IndividualPlanPolicy::view — the own tutor (draft or active) and the student (active plan,
 * read only, RF-PLA-07). The admin never (C-10). B7: a placement the user cannot see answers 404.
 */
class PlanMatrixPdfController extends Controller
{
    public function __invoke(Request $request, string $placement, MatrixBuilder $matrices, PdfRenderer $renderer): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless((bool) config('dual.features.planning'), 404);
        $placement = Placement::visibleTo($user)->with(['student', 'cycle', 'academicYear', 'company'])->findOrFail((int) $placement);
        $plan = IndividualPlan::query()->where('placement_id', $placement->id)->firstOrFail();
        Gate::authorize('view', $plan);

        SecurityLog::event('plan_matrix_pdf_downloaded', ['placement_id' => $placement->id, 'plan_id' => $plan->id]);

        $matrix = $matrices->forPlan($plan->setRelation('placement', $placement));
        $title = __('plan.pdf.title', [], 'eu').' / '.__('plan.pdf.title', [], 'es');

        return $renderer->download(new PdfDocument(
            view: 'pdf.plan-matrix',
            data: [
                'matrix' => $matrix,
                'info' => [
                    'student' => $placement->student->full_name,
                    'cycle' => $placement->cycle->name_eu,
                    'year' => $placement->academicYear->code,
                    'company' => $placement->company?->name,
                    'generated' => CarbonImmutable::now()->format('Y/m/d'),
                ],
            ],
            title: $title,
            lang: 'eu',
            orientation: 'landscape',
            subject: $placement->academicYear->code,
        ), 'banakako-plana-'.$placement->id.'.pdf');
    }
}
