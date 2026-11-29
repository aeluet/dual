<?php

namespace App\Support\Pdf;

use Barryvdh\DomPDF\PDF;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;

/**
 * The one entry point to generate PDFs (ADR-0007): dompdf (barryvdh/laravel-dompdf) with
 * Carlito embedded, no remote resources, no PHP/JS in templates, metadata (title, language,
 * subject, creator) and selectable text.
 *
 *   $bytes = app(PdfRenderer::class)->render(new PdfDocument('pdf.evaluation.ficha', $data, $title, 'eu'));
 *   return app(PdfRenderer::class)->download($document, 'ebaluazioa.pdf');
 *
 * Templates extend `pdf.layouts.base` (header with logos + centre address, footer, fonts).
 */
final class PdfRenderer
{
    /**
     * Hardened dompdf options; they override config/dompdf.php defaults.
     *
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $fontCache = storage_path('fonts');
        File::ensureDirectoryExists($fontCache);

        return [
            'font_dir' => $fontCache,
            'font_cache' => $fontCache,
            'chroot' => [resource_path('fonts'), resource_path('images/brand')],
            'enable_remote' => false,
            'enable_php' => false,
            'enable_javascript' => false,
            'enable_font_subsetting' => true,
            'enable_html5_parser' => true,
            'default_font' => 'Carlito',
            'default_media_type' => 'print',
            'dpi' => 96,
        ];
    }

    public function render(PdfDocument $document): string
    {
        $previous = App::getLocale();
        App::setLocale($document->lang);

        try {
            /** @var PDF $pdf */
            $pdf = app('dompdf.wrapper');
            $pdf->setOptions($this->options(), true)
                ->setPaper($document->paper, $document->orientation)
                ->loadView($document->view, $document->data + ['pdf' => $document])
                ->addInfo(array_filter([
                    'Title' => $document->title,
                    'Subject' => $document->subject,
                    'Author' => (string) config('dual.centre.name'),
                    'Creator' => (string) config('app.name'),
                ]));

            return PdfLanguage::inject($pdf->output(), $document->lang);
        } finally {
            App::setLocale($previous);
        }
    }

    public function download(PdfDocument $document, string $filename): Response
    {
        return $this->respond($document, $filename, 'attachment');
    }

    public function inline(PdfDocument $document, string $filename): Response
    {
        return $this->respond($document, $filename, 'inline');
    }

    private function respond(PdfDocument $document, string $filename, string $disposition): Response
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'document.pdf';

        return new Response($this->render($document), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$safe.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
