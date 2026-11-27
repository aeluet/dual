<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Documents\Models\Document;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes one document version and its file (RF-DOC-02). Authorisation (DocumentPolicy::delete)
 * is checked by the caller. The activity log keeps the record of the deletion.
 */
final class DeleteDocument
{
    public function __invoke(Document $document): void
    {
        $context = ['document_id' => $document->id, 'placement_id' => $document->placement_id, 'type' => $document->type->value, 'version' => $document->version];

        $document->delete();
        Storage::disk($document->disk)->delete($document->path);

        SecurityLog::event('document_deleted', $context);
    }
}
