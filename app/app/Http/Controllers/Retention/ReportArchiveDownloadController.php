<?php

namespace App\Http\Controllers\Retention;

use App\Domain\Retention\Models\ReportArchive;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * RF-INF-03 (E15, ADR-0024): the only way to get a report ZIP. ReportArchivePolicy::download
 * (admin, ready, not expired: 403 otherwise), audited, streamed from the private disk.
 */
class ReportArchiveDownloadController extends Controller
{
    public function __invoke(Request $request, string $archive): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = ReportArchive::query()->with(['cycle', 'academicYear'])->findOrFail((int) $archive);
        Gate::authorize('download', $model);

        activity('retention')->performedOn($model)->causedBy($user)->event('report_archive_downloaded')->log('report_archive_downloaded');
        SecurityLog::event('report_archive_downloaded', ['archive_id' => $model->id]);

        $name = 'txostenak-'.Str::slug($model->cycle->code.'-'.$model->academicYear->code).'.zip';

        return Storage::disk((string) $model->disk)->download((string) $model->path, $name, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
