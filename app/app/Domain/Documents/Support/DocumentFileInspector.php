<?php

namespace App\Domain\Documents\Support;

use App\Domain\Documents\Exceptions\InvalidDocumentFile;
use App\Support\Files\ZipContainer;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * SEC-17 / RF-DOC-03: validates the REAL content of an upload, not what the browser claims.
 * The extension must be whitelisted AND the content (libmagic) must match that extension, so a
 * `.php` renamed to `.pdf`, or a PNG renamed to `.pdf`, is rejected. Office files are ZIP
 * containers: the expected part (word/document.xml, xl/workbook.xml) must be inside, and no
 * macros (vbaProject.bin) or external links (externalLinks/) are accepted (B9, ADR-0017).
 */
final class DocumentFileInspector
{
    /** extension => accepted content MIME types */
    public const TYPES = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
    ];

    private const OFFICE_PARTS = ['docx' => 'word/document.xml', 'xlsx' => 'xl/workbook.xml'];

    private const ZIP_MIMES = ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'];

    /**
     * @return array{extension: string, mime: string}
     *
     * @throws InvalidDocumentFile
     */
    public function inspect(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = array_intersect_key(self::TYPES, array_flip($this->allowedExtensions()));

        if (! isset($allowed[$extension])) {
            throw new InvalidDocumentFile('extension');
        }

        $maxBytes = (int) config('dual.documents.max_kb', 10240) * 1024;
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidDocumentFile('size');
        }

        $path = (string) $file->getRealPath();
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (in_array($mime, $allowed[$extension], true)) {
            if (isset(self::OFFICE_PARTS[$extension]) && ! $this->zipContains($path, self::OFFICE_PARTS[$extension])) {
                throw new InvalidDocumentFile('content');
            }

            return ['extension' => $extension === 'jpeg' ? 'jpg' : $extension, 'mime' => $mime];
        }

        // Some libmagic builds report OOXML files as plain ZIP: accept only with the right inner part.
        if (isset(self::OFFICE_PARTS[$extension]) && in_array($mime, self::ZIP_MIMES, true)
            && $this->zipContains($path, self::OFFICE_PARTS[$extension])) {
            return ['extension' => $extension, 'mime' => self::TYPES[$extension][0]];
        }

        throw new InvalidDocumentFile('content');
    }

    /** @return list<string> */
    public function allowedExtensions(): array
    {
        /** @var list<string> $configured */
        $configured = (array) config('dual.documents.mimes', array_keys(self::TYPES));

        return array_map('strtolower', $configured);
    }

    private function zipContains(string $path, string $entry): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        try {
            if ($zip->locateName($entry) === false || $zip->locateName('[Content_Types].xml') === false) {
                return false;
            }
        } finally {
            $zip->close();
        }

        return ! $this->hasActiveContent($path);
    }

    /** B9: macros or links to external workbooks. */
    private function hasActiveContent(string $path): bool
    {
        foreach (ZipContainer::entries($path) as $name) {
            $name = strtolower($name);
            if (str_ends_with($name, 'vbaproject.bin') || str_contains($name, 'externallinks/')) {
                return true;
            }
        }

        return false;
    }
}
