<?php

namespace App\Domain\Shared\Normalizers;

use Illuminate\Support\Str;

/**
 * Cycle names as they appear in the Excel files, normalised for cycle_aliases (RF-IMP-10).
 */
final class CycleName
{
    public static function normalize(?string $value): string
    {
        return Text::squish((string) preg_replace('/[^a-z0-9 ]+/', ' ', Text::fold($value)));
    }

    /** "IE_Ziklo_WAG.xlsx" → "WAG" (RF-CAT-01). */
    public static function codeFromIeFileName(string $fileName): ?string
    {
        if (preg_match('/^IE_Ziklo_([A-Za-z0-9]+)\.xlsx$/i', basename($fileName), $m) !== 1) {
            return null;
        }

        return Str::upper($m[1]);
    }
}
