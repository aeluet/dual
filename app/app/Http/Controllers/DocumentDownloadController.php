<?php

namespace App\Http\Controllers;

use App\Domain\Documents\Models\Document;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * RF-DOC-04 / SEC-18: the only way to get a document. Authorises with DocumentPolicy::download,
 * logs the download (SEC-21) and streams the file from the private disk as an attachment.
 * The path always comes from the database, never from the request.
 */
class DocumentDownloadController extends Controller
{
    public function __invoke(Document $document): StreamedResponse
    {
        Gate::authorize('download', $document);

        SecurityLog::event('document_downloaded', [
            'document_id' => $document->id,
            'placement_id' => $document->placement_id,
        ]);

        return Storage::disk($document->disk)->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime,
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
