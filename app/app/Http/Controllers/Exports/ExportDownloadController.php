<?php

namespace App\Http\Controllers\Exports;

use App\Domain\Exports\Actions\AuditExport;
use App\Domain\Exports\Models\DataExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * E16 (ADR-0021): the only way to get an export file. Someone else's export answers 404; an
 * expired or unfinished one, 403 (DataExportPolicy::download). The path comes from the database.
 * Every download is audited.
 */
class ExportDownloadController extends Controller
{
    public function __invoke(Request $request, string $export, AuditExport $audit): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $export = DataExport::query()->ownedBy($user)->findOrFail((int) $export);
        Gate::authorize('download', $export);

        $audit('export_downloaded', $user, $export->kind, [], $export, $export->rows);

        return Storage::disk($export->disk)->download((string) $export->path, (string) $export->file_name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
