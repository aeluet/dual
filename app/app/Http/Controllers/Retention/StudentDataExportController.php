<?php

namespace App\Http\Controllers\Retention;

use App\Domain\Placements\Models\Student;
use App\Domain\Retention\Actions\BuildStudentDataExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use App\Support\Pdf\PdfDocument;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-28 (E15, ADR-0024): the admin exports all the data of a student (JSON or PDF) from the
 * placement file. POST + CSRF (a deliberate act, never a prefetchable link); StudentPolicy::export;
 * audited (activity log + security log). The file is built in memory and streamed as an
 * attachment with no-store: it is never written to any disk, public or private.
 * No personal data in the file name (datuak-<student id>-<date>).
 */
class StudentDataExportController extends Controller
{
    public function __invoke(Request $request, string $student, BuildStudentDataExport $build, PdfRenderer $renderer): Response
    {
        $format = $request->validate(['format' => ['required', 'in:json,pdf']])['format'];
        /** @var User $user */
        $user = $request->user();
        $model = Student::query()->findOrFail((int) $student);
        Gate::authorize('export', $model);

        $data = $build($model);

        activity('placements')
            ->performedOn($model)
            ->causedBy($user)
            ->withProperties(['format' => $format])
            ->event('student_data_exported')
            ->log('student_data_exported');
        SecurityLog::event('student_data_exported', ['student_id' => $model->id, 'format' => $format]);

        $name = 'datuak-'.$model->id.'-'.now()->format('Ymd');
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        if ($format === 'json') {
            $json = (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            return response($json, 200, $headers + [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$name.'.json"',
            ]);
        }

        $lang = in_array($user->locale, ['eu', 'es'], true) ? $user->locale : 'eu';

        return $renderer->download(new PdfDocument(
            view: 'pdf.retention.student-export',
            data: ['export' => $data],
            title: (string) __('retention.export.pdf_title', [], $lang),
            lang: $lang,
        ), $name.'.pdf')->withHeaders($headers);
    }
}
