<?php

namespace Tests\Support;

/**
 * poppler helpers for PDF tests (ADR-0007): text with whitespace collapsed and page count.
 * Both return null when poppler (pdftotext / pdfinfo) is not installed: tests then skip that part.
 */
final class PdfText
{
    public static function text(string $pdf): ?string
    {
        $pdftotext = trim((string) shell_exec('command -v pdftotext'));
        if ($pdftotext === '') {
            return null;
        }

        return (string) preg_replace('/\s+/u', ' ', self::run(escapeshellarg($pdftotext).' -enc UTF-8 %s - 2>&1', $pdf));
    }

    public static function pages(string $pdf): ?int
    {
        $pdfinfo = trim((string) shell_exec('command -v pdfinfo'));
        if ($pdfinfo === '') {
            return null;
        }

        return preg_match('/Pages:\s+(\d+)/', self::run(escapeshellarg($pdfinfo).' %s 2>&1', $pdf), $m) === 1 ? (int) $m[1] : null;
    }

    private static function run(string $command, string $pdf): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'dual-pdf');
        file_put_contents($file, $pdf);
        try {
            return (string) shell_exec(sprintf($command, escapeshellarg($file)));
        } finally {
            unlink($file);
        }
    }
}
