<?php

namespace App\Domain\Shared\Normalizers;

use Illuminate\Support\Str;

/**
 * Low-level text folding shared by every normaliser.
 */
final class Text
{
    /** Collapse any run of whitespace into a single space and trim. */
    public static function squish(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /** Lower-case ASCII without accents, whitespace collapsed. */
    public static function fold(?string $value): string
    {
        return self::squish(Str::lower(Str::ascii((string) $value)));
    }

    /** Upper-case, without spaces, dots, hyphens or slashes (identifiers). */
    public static function compactUpper(?string $value): string
    {
        return Str::upper((string) preg_replace('/[\s.\-\/_]+/u', '', (string) $value));
    }
}
