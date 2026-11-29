<?php

namespace App\Support\Pdf;

use RuntimeException;

/**
 * Adds the document language (/Lang) to the PDF catalogue (spec §10.2, WCAG PDF16): dompdf's
 * CPDF backend writes /Title but has no option for /Lang. The entry is inserted into the
 * "/Type /Catalog" dictionary and the classic xref table + startxref are shifted accordingly,
 * so the file stays valid (checked in tests/Feature/Pdf/PdfRendererTest.php).
 */
final class PdfLanguage
{
    public static function inject(string $pdf, string $lang): string
    {
        $marker = '/Type /Catalog';
        $at = strpos($pdf, $marker);
        if ($at === false || str_contains($pdf, '/Lang (')) {
            return $pdf;
        }

        $insertAt = $at + strlen($marker);
        $insertion = "\n/Lang (".preg_replace('/[^A-Za-z-]/', '', $lang).')';
        $delta = strlen($insertion);
        $pdf = substr($pdf, 0, $insertAt).$insertion.substr($pdf, $insertAt);

        // Shift every xref entry that points after the insertion point.
        if (preg_match('/\nxref\n(\d+) (\d+)\n/', $pdf, $m, PREG_OFFSET_CAPTURE) !== 1) {
            throw new RuntimeException('The PDF has no classic xref table: cannot add /Lang.');
        }
        $xrefStart = $m[0][1] + 1;
        $entriesStart = $m[0][1] + strlen($m[0][0]);
        $count = (int) $m[2][0];

        for ($i = 0; $i < $count; $i++) {
            $pos = $entriesStart + $i * 20;
            $entry = substr($pdf, $pos, 20);
            if (preg_match('/^(\d{10}) (\d{5}) n/', $entry, $e) === 1 && (int) $e[1] > $insertAt) {
                $pdf = substr_replace($pdf, str_pad((string) ((int) $e[1] + $delta), 10, '0', STR_PAD_LEFT), $pos, 10);
            }
        }

        // startxref points at the "xref" keyword, which moved by $delta (it is after the catalogue).
        return (string) preg_replace_callback(
            '/startxref\n(\d+)\n%%EOF\s*$/',
            fn (array $s): string => 'startxref'."\n".$xrefStart."\n%%EOF\n",
            $pdf,
        );
    }
}
