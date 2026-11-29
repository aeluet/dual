<?php

namespace App\Support\Formatting;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\App;

/**
 * Locale-aware formats (UX-13): eu 2026/11/27, es 27/11/2026, decimal comma in both.
 * Blade helpers: format_date(), format_datetime(), format_decimal() (app/Support/helpers.php).
 */
final class Format
{
    /**
     * @return array{date: string, datetime: string, decimal_separator: string, thousands_separator: string}
     */
    private static function formats(): array
    {
        /** @var array<string, array{date: string, datetime: string, decimal_separator: string, thousands_separator: string}> $all */
        $all = config('dual.formats');

        return $all[App::getLocale()] ?? $all['eu'];
    }

    public static function date(?CarbonInterface $date): string
    {
        return $date?->format(self::formats()['date']) ?? '';
    }

    public static function datetime(?CarbonInterface $date): string
    {
        return $date?->format(self::formats()['datetime']) ?? '';
    }

    public static function decimal(int|float|string|null $value, int $decimals = 1): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $f = self::formats();

        return number_format((float) $value, $decimals, $f['decimal_separator'], $f['thousands_separator']);
    }

    /** Grades are stored as integer tenths (plan §4.2): 78 → "7,8". */
    public static function tenths(?int $tenths): string
    {
        if ($tenths === null) {
            return '';
        }
        $sign = $tenths < 0 ? '-' : '';
        $abs = abs($tenths);

        return $sign.intdiv($abs, 10).self::formats()['decimal_separator'].($abs % 10);
    }

    /** Integer scaled by 10^decimals, without floats (E13 contribution): (195, 2) → "1,95". */
    public static function scaled(int $value, int $decimals): string
    {
        if ($decimals <= 0) {
            return (string) $value;
        }
        $sign = $value < 0 ? '-' : '';
        $abs = abs($value);
        $factor = 10 ** $decimals;

        return $sign.intdiv($abs, $factor).self::formats()['decimal_separator']
            .str_pad((string) ($abs % $factor), $decimals, '0', STR_PAD_LEFT);
    }
}
