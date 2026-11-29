<?php

namespace App\Domain\Reports\Jobs;

use App\Domain\Documents\Actions\StoreDocument;
use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reports\Actions\BuildStudentReport;
use App\Domain\Reports\Notifications\StudentReportReady;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Events\TaskActionCompleted;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * E14 · RF-INF-01/02: renders the student PDF report in the queue and stores it as a private
 * document of the placement, then tells the requester (queued, encrypted mail with minimal data).
 *
 * Only ids travel through the queue (ShouldBeEncrypted anyway, SEC-20); never the PDF bytes.
 * Authorisation is checked again when the job runs (PlacementPolicy::generateReport), and the
 * reflections are included only if the requester may read them (the own tutor — never the admin,
 * C-10, ADR-0020); such a report gets its own type, seen only by the current tutor.
 * Every generation is written to the audit log and the security log, and completes the report task.
 */
final class GenerateStudentReport implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public readonly int $placementId,
        public readonly int $requestedBy,
        public readonly bool $includeReflections = false,
    ) {}

    public function handle(BuildStudentReport $build, PdfRenderer $renderer, StoreDocument $store): void
    {
        $user = User::query()->find($this->requestedBy);
        $placement = Placement::query()->find($this->placementId);
        if ($user === null || $placement === null || ! $user->active || ! $user->can('generateReport', $placement)) {
            SecurityLog::event('student_report_denied', ['placement_id' => $this->placementId, 'requested_by' => $this->requestedBy]);

            return;
        }

        $withReflections = $this->includeReflections && self::mayIncludeReflections($user, $placement);
        $report = $build($placement, $withReflections);
        $lang = in_array($user->locale, ['eu', 'es'], true) ? $user->locale : 'eu';

        $pdf = $renderer->render(new PdfDocument(
            view: 'pdf.reports.student',
            data: ['report' => $report],
            title: (string) __('reports.pdf.title', [], $lang),
            lang: $lang,
            subject: $report->cover['year'],
        ));

        $type = $withReflections ? DocumentType::ReportWithReflections : DocumentType::Report;
        $document = $store->storeGenerated($placement, $type, $pdf, self::fileName($placement, $report->generatedAt->format('Ymd-His')), 'application/pdf', $user);

        activity('placements')
            ->performedOn($document)
            ->causedBy($user)
            ->withProperties(['placement_id' => $placement->id, 'include_reflections' => $withReflections])
            ->event('student_report_generated')
            ->log('student_report_generated');
        SecurityLog::event('student_report_generated', [
            'placement_id' => $placement->id,
            'document_id' => $document->id,
            'include_reflections' => $withReflections,
        ]);

        TaskActionCompleted::dispatch($placement, TaskType::Report, null, $document);

        $user->notify(new StudentReportReady(
            studentName: $report->cover['student'],
            url: route('placements.show', ['placement' => $placement->id, 'tab' => 'documents']),
        ));
    }

    /** ADR-0020: only who may read the reflections on screen (the own tutor). Never the admin as such. */
    public static function mayIncludeReflections(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user) && $user->can('viewAny', [StudentReflection::class, $placement]);
    }

    /** No personal data in the file name: txostena-<placement>-<timestamp>.pdf */
    public static function fileName(Placement $placement, string $stamp): string
    {
        return 'txostena-'.$placement->id.'-'.$stamp.'.pdf';
    }
}
