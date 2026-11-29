<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Events\RequiredDocumentsUploaded;
use App\Domain\Documents\Exceptions\InvalidDocumentFile;
use App\Domain\Documents\Models\Document;
use App\Domain\Documents\Support\DocumentFileInspector;
use App\Domain\Documents\Support\RequiredDocuments;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores a placement document (RF-DOC-01…06, SEC-17/18). Authorisation (DocumentPolicy::create)
 * is checked by the caller.
 *
 *  - content checked by DocumentFileInspector (whitelist + real MIME + 10 MB);
 *  - private disk `documents`, file name regenerated as <placement>/<uuid>.<ext>; the original
 *    name is kept for display only (basename, trimmed);
 *  - same type again = new version (version = max + 1), the previous ones are kept (RF-DOC-06);
 *  - emits RequiredDocumentsUploaded when this upload completes the checklist (RF-DOC-05).
 */
final class StoreDocument
{
    public function __construct(
        private readonly DocumentFileInspector $inspector,
        private readonly RequiredDocuments $required,
    ) {}

    /** @throws InvalidDocumentFile */
    public function __invoke(Placement $placement, DocumentType $type, UploadedFile $file, User $uploader): Document
    {
        ['extension' => $extension, 'mime' => $mime] = $this->inspector->inspect($file);

        $disk = (string) config('dual.documents.disk', 'documents');
        $path = $placement->id.'/'.Str::uuid()->toString().'.'.$extension;
        $missingBefore = $this->required->missing($placement);

        Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));

        try {
            $document = DB::transaction(function () use ($placement, $type, $file, $uploader, $disk, $path, $mime): Document {
                $version = (int) Document::query()
                    ->where('placement_id', $placement->id)
                    ->where('type', $type->value)
                    ->lockForUpdate()
                    ->max('version');

                return Document::query()->create([
                    'placement_id' => $placement->id,
                    'type' => $type,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $this->displayName($file),
                    'mime' => $mime,
                    'size' => (int) $file->getSize(),
                    'version' => $version + 1,
                    'uploaded_by' => $uploader->id,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }

        SecurityLog::event('document_uploaded', [
            'document_id' => $document->id,
            'placement_id' => $placement->id,
            'type' => $type->value,
            'version' => $document->version,
        ]);

        if ($missingBefore !== [] && $this->required->missing($placement) === []) {
            RequiredDocumentsUploaded::dispatch($placement, $document);
        }

        return $document;
    }

    /**
     * E14: stores a file the app generated itself (the student PDF report), never an upload: no
     * content sniffing, same private disk, UUID name and versioning. Only generated types are accepted.
     */
    public function storeGenerated(Placement $placement, DocumentType $type, string $contents, string $displayName, string $mime, User $by): Document
    {
        if (! $type->isGenerated()) {
            throw new \InvalidArgumentException("{$type->value} documents are uploaded, not generated.");
        }

        $disk = (string) config('dual.documents.disk', 'documents');
        $extension = strtolower(pathinfo($displayName, PATHINFO_EXTENSION)) ?: 'pdf';
        $path = $placement->id.'/'.Str::uuid()->toString().'.'.$extension;

        Storage::disk($disk)->put($path, $contents);

        try {
            $document = DB::transaction(function () use ($placement, $type, $contents, $displayName, $mime, $by, $disk, $path): Document {
                $version = (int) Document::query()
                    ->where('placement_id', $placement->id)
                    ->where('type', $type->value)
                    ->lockForUpdate()
                    ->max('version');

                return Document::query()->create([
                    'placement_id' => $placement->id,
                    'type' => $type,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => Str::limit($displayName, 200, ''),
                    'mime' => $mime,
                    'size' => strlen($contents),
                    'version' => $version + 1,
                    'uploaded_by' => $by->id,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }

        SecurityLog::event('document_generated', [
            'document_id' => $document->id,
            'placement_id' => $placement->id,
            'type' => $type->value,
            'version' => $document->version,
        ]);

        return $document;
    }

    private function displayName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);

        return Str::limit(trim($name) !== '' ? trim($name) : 'document', 200, '');
    }
}
