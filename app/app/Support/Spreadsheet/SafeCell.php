<?php

namespace App\Support\Spreadsheet;

/**
 * M2 (ADR-0017): CSV/formula injection. Text that a spreadsheet would read as a formula
 * (starting with = + - @ TAB CR) gets a leading apostrophe. Use it for every cell of every
 * export; the Excel exports also go through FormulaSafeValueBinder (config/excel.php).
 */
final class SafeCell
{
    public static function text(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * @param  array<int|string, string>  $row
     * @return array<int|string, string>
     */
    public static function row(array $row): array
    {
        return array_map(self::text(...), $row);
    }
}
