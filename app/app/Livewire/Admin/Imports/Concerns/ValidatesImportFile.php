<?php

namespace App\Livewire\Admin\Imports\Concerns;

use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Support\ImportPipeline;
use App\Support\Files\ZipContainer;
use Closure;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Upload validation (SEC-17, SEC-19): size limit, extension and MIME whitelist, and the CONTENT
 * must be readable by the expected PhpSpreadsheet reader (a renamed file is refused).
 */
trait ValidatesImportFile
{
    /** @var array<string, list<string>> */
    private static array $mimes = [
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel.sheet.macroenabled.12', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/cdfv2', 'application/x-ole-storage', 'application/octet-stream'],
    ];

    /**
     * @return list<mixed>
     */
    protected function fileRules(ImportKind $kind): array
    {
        $spec = ImportPipeline::FILES[$kind->value];
        $mimes = $kind === ImportKind::Calendar ? self::$mimes['xls'] : self::$mimes['xlsx'];

        return [
            'required',
            'file',
            'max:'.(int) config('dual.imports.max_kb', 5120),
            'extensions:'.implode(',', $spec['extensions']),
            function (string $attribute, mixed $value, Closure $fail) use ($mimes, $spec): void {
                if (! $value instanceof UploadedFile) {
                    return;
                }
                if (! in_array(strtolower((string) $value->getMimeType()), $mimes, true)) {
                    $fail((string) __('imports.upload.wrong_type'));

                    return;
                }
                // B3: zip bomb check before PhpSpreadsheet touches the file.
                $mb = (int) config('dual.imports.max_uncompressed_mb', 50);
                if (ZipContainer::expandsOver((string) $value->getRealPath(), $mb * 1024 * 1024)) {
                    $fail((string) __('imports.upload.too_large_uncompressed', ['mb' => $mb]));

                    return;
                }
                try {
                    IOFactory::identify((string) $value->getRealPath(), $spec['readers']);
                } catch (Throwable) {
                    $fail((string) __('imports.upload.wrong_type'));
                }
            },
        ];
    }
}
