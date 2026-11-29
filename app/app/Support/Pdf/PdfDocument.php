<?php

namespace App\Support\Pdf;

use InvalidArgumentException;

/**
 * What to render (ADR-0007): a Blade view that extends `pdf.layouts.base`, its data and the
 * PDF metadata. `title` becomes the <title> and the PDF /Title; `lang` the <html lang> and the
 * catalogue /Lang (spec §10.2: title, language, reading order, selectable text).
 */
final readonly class PdfDocument
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $view,
        public array $data,
        public string $title,
        public string $lang = 'eu',
        public string $orientation = 'portrait',
        public string $paper = 'a4',
        public ?string $subject = null,
    ) {
        if (! in_array($orientation, ['portrait', 'landscape'], true)) {
            throw new InvalidArgumentException("Unknown orientation {$orientation}.");
        }
        if (preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang) !== 1) {
            throw new InvalidArgumentException("Not a BCP 47 language tag: {$lang}.");
        }
    }
}
