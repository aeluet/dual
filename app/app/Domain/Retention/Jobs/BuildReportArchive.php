<?php

namespace App\Domain\Retention\Jobs;

use App\Domain\Documents\Actions\StoreDocument;
use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use App\Domain\Reports\Actions\BuildStudentReport;
use App\Domain\Reports\Jobs\GenerateStudentReport;
use App\Domain\Retention\Enums\ReportArchiveStatus;
use App\Domain\Retention\Models\ReportArchive;
use App\Domain\Retention\Notifications\ReportArchiveReady;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * RF-INF-03 (ADR-0024): builds the ZIP with the student reports of a cycle and academic year.
 *
 *  - per placement, the LATEST `report` document is reused; if there is none, one is generated
 *    (BuildStudentReport, without reflections) and stored as a private document, as E14 does;
 *  - `report_reflections` documents are NEVER included (ADR-0020), and generated reports never
 *    carry reflections: the ZIP is an admin tool and the admin does not see them (C-10);
 *  - the latest signed evaluation ficha is added too (C-6: what the centre must archive);
 *  - the ZIP (ZipArchive) goes to the private `archives` disk with a UUID name and expires after
 *    report_archives.ttl_hours (dual:prune-report-archives deletes it); the admin is told.
 *
 * Only ids travel through the queue (encrypted anyway, SEC-20). Authorisation is checked again
 * when the job runs.
 */
final class BuildReportArchive implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(
        public readonly int $archiveId,
        public readonly int $requestedBy,
    ) {}

    public function handle(BuildStudentReport $build, PdfRenderer $renderer, StoreDocument $store): void
    {
        $archive = ReportArchive::query()->find($this->archiveId);
        if ($archive === null || $archive->status !== ReportArchiveStatus::Pending) {
            return;
        }
        $user = User::query()->find($this->requestedBy);
        if ($user === null || ! $user->active || ! $user->can('create', ReportArchive::class)) {
            $archive->update(['status' => ReportArchiveStatus::Failed]);
            SecurityLog::event('report_archive_denied', ['archive_id' => $archive->id, 'requested_by' => $this->requestedBy]);

            return;
        }

        $lang = in_array($user->locale, ['eu', 'es'], true) ? $user->locale : 'eu';
        $placements = Placement::query()
            ->where('academic_year_id', $archive->academic_year_id)
            ->where('cycle_id', $archive->cycle_id)
            ->with(['student', 'cycle', 'academicYear'])
            ->orderBy('id')
            ->get();
        if ($placements->isEmpty()) {
            throw new RuntimeException('No placements to archive.');
        }

        $folder = Str::slug($placements->first()->cycle->code.'-'.$placements->first()->academicYear->code);
        $tmp = (string) tempnam(sys_get_temp_dir(), 'dual-zip-');
        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create the ZIP file.');
        }

        $generated = 0;
        try {
            foreach ($placements as $placement) {
                $base = $folder.'/'.Str::slug($placement->student->full_name).'-'.$placement->id;

                $report = self::latest($placement, DocumentType::Report);
                if ($report === null) {
                    $report = $this->generate($placement, $user, $lang, $archive, $build, $renderer, $store);
                    $generated++;
                }
                $zip->addFromString($base.'-txostena.pdf', (string) Storage::disk($report->disk)->get($report->path));

                $signed = self::latest($placement, DocumentType::SignedEvaluation);
                if ($signed !== null) {
                    $extension = strtolower(pathinfo($signed->path, PATHINFO_EXTENSION)) ?: 'pdf';
                    $zip->addFromString($base.'-ebaluazioa-sinatua.'.$extension, (string) Storage::disk($signed->disk)->get($signed->path));
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('Cannot write the ZIP file.');
            }

            $disk = (string) config('dual.report_archives.disk', 'archives');
            $path = Str::uuid()->toString().'.zip';
            $stream = fopen($tmp, 'rb');
            Storage::disk($disk)->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        } finally {
            @unlink($tmp);
        }

        $hours = (int) config('dual.report_archives.ttl_hours', 72);
        $archive->update([
            'status' => ReportArchiveStatus::Ready,
            'disk' => $disk,
            'path' => $path,
            'size' => Storage::disk($disk)->size($path),
            'placements_count' => $placements->count(),
            'reports_generated' => $generated,
            'expires_at' => now()->addHours($hours),
        ]);

        activity('retention')
            ->performedOn($archive)
            ->causedBy($user)
            ->withProperties(['placements' => $placements->count(), 'reports_generated' => $generated])
            ->event('report_archive_built')
            ->log('report_archive_built');
        SecurityLog::event('report_archive_built', ['archive_id' => $archive->id, 'placements' => $placements->count(), 'reports_generated' => $generated]);

        $user->notify(new ReportArchiveReady(
            cycle: (string) $placements->first()->cycle->code,
            year: (string) $placements->first()->academicYear->code,
            hours: $hours,
            url: route('admin.retention.index'),
        ));
    }

    public function failed(?Throwable $e): void
    {
        ReportArchive::query()->whereKey($this->archiveId)->where('status', ReportArchiveStatus::Pending->value)
            ->update(['status' => ReportArchiveStatus::Failed->value]);
        SecurityLog::event('report_archive_failed', ['archive_id' => $this->archiveId, 'error' => $e !== null ? $e::class : null]);
    }

    private static function latest(Placement $placement, DocumentType $type): ?Document
    {
        return Document::query()->where('placement_id', $placement->id)->where('type', $type->value)
            ->orderByDesc('version')->orderByDesc('id')->first();
    }

    /** Same rendering and storage as E14 (GenerateStudentReport), never with reflections. */
    private function generate(Placement $placement, User $user, string $lang, ReportArchive $archive, BuildStudentReport $build, PdfRenderer $renderer, StoreDocument $store): Document
    {
        $report = $build($placement, false);
        $pdf = $renderer->render(new PdfDocument(
            view: 'pdf.reports.student',
            data: ['report' => $report],
            title: (string) __('reports.pdf.title', [], $lang),
            lang: $lang,
            subject: $report->cover['year'],
        ));
        $document = $store->storeGenerated($placement, DocumentType::Report, $pdf, GenerateStudentReport::fileName($placement, $report->generatedAt->format('Ymd-His')), 'application/pdf', $user);

        activity('placements')
            ->performedOn($document)
            ->causedBy($user)
            ->withProperties(['placement_id' => $placement->id, 'include_reflections' => false, 'archive_id' => $archive->id])
            ->event('student_report_generated')
            ->log('student_report_generated');
        SecurityLog::event('student_report_generated', ['placement_id' => $placement->id, 'document_id' => $document->id, 'include_reflections' => false, 'archive_id' => $archive->id]);

        return $document;
    }
}
