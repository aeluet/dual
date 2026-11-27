<?php

namespace App\Domain\Imports\Support;

use App\Domain\Shared\Normalizers\Text;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Conversions of raw cell strings (spec §7.1–7.2). Every method returns null for an
 * empty cell (blank or "0") and false when the value is present but unreadable.
 */
final class ExcelValue
{
    public static function isBlank(?string $value): bool
    {
        $value = Text::squish($value);

        return $value === '' || $value === '0';
    }

    /** Text with collapsed spaces, or null for blank / "0". */
    public static function text(?string $value): ?string
    {
        return self::isBlank($value) ? null : Text::squish($value);
    }

    /** Sí/No, X, 1, Bai → true. */
    public static function yes(?string $value): bool
    {
        $folded = Text::fold($value);

        return in_array($folded, ['si', 's', 'x', '1', 'yes', 'y', 'bai', 'true'], true);
    }

    /** "2026-06-17 00:00:00.0", "2026/09/01", "01/09/2026" or an Excel serial → "Y-m-d". */
    public static function date(?string $value): string|false|null
    {
        if (self::isBlank($value)) {
            return null;
        }

        $value = Text::squish($value);

        if (preg_match('/^\d+(\.\d+)?$/', $value) === 1) {
            $serial = (float) $value;
            if ($serial < 20000 || $serial > 80000) { // 1954..2119: anything else is not a date
                return false;
            }
            try {
                return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject($serial))->format('Y-m-d');
            } catch (Throwable) {
                return false;
            }
        }

        $patterns = [
            '/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]\d{1,2}:\d{2}(?::\d{2}(?:\.\d+)?)?)?$/' => [1, 2, 3],
            '/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/' => [1, 2, 3],
            '/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/' => [3, 2, 1],
        ];

        foreach ($patterns as $regex => [$y, $m, $d]) {
            if (preg_match($regex, $value, $parts) === 1) {
                $year = (int) $parts[$y];
                $month = (int) $parts[$m];
                $day = (int) $parts[$d];

                return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : false;
            }
        }

        return false;
    }

    public static function integer(?string $value): int|false|null
    {
        $value = Text::squish($value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^-?\d+(\.0+)?$/', $value) !== 1) {
            return false;
        }

        return (int) $value;
    }

    /** Decimal with 2 places as a string ("3.00"), accepting a comma separator. */
    public static function decimal(?string $value): string|false|null
    {
        $value = str_replace(',', '.', Text::squish($value));
        if ($value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return false;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /** "8:00" / "08:00" / Excel fraction of a day → "HH:MM". */
    public static function time(?string $value): string|false|null
    {
        $value = Text::squish($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^0?\.\d+$/', $value) === 1) {
            $minutes = (int) round((float) $value * 24 * 60);

            return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m) !== 1 || (int) $m[1] > 23 || (int) $m[2] > 59) {
            return false;
        }

        return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
    }
}
