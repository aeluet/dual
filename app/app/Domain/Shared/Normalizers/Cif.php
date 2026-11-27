<?php

namespace App\Domain\Shared\Normalizers;

/**
 * Company tax identifiers (RF-ALT-03, C-7): CIF for legal entities and
 * NIF/NIE for natural persons (self-employed companies).
 */
final class Cif
{
    private const CONTROL_LETTERS = 'JABCDEFGHI';

    /** First letters whose control character must be a letter. */
    private const LETTER_CONTROL = ['K', 'L', 'M', 'N', 'P', 'Q', 'R', 'S', 'W'];

    /** First letters whose control character must be a digit. */
    private const DIGIT_CONTROL = ['A', 'B', 'E', 'H'];

    public static function normalize(?string $value): string
    {
        return Text::compactUpper($value);
    }

    /** The Excel uses "0" for "no company" (spec §7.1). */
    public static function isEmpty(?string $value): bool
    {
        $value = self::normalize($value);

        return $value === '' || $value === '0';
    }

    /**
     * A natural person when it starts with a digit (DNI) or X, Y, Z (NIE) or K, L, M (special NIF) (C-7).
     */
    public static function isNaturalPerson(?string $value): bool
    {
        return preg_match('/^[0-9XYZKLM]/', self::normalize($value)) === 1;
    }

    public static function isValid(?string $value): bool
    {
        $value = self::normalize($value);

        if (preg_match('/^(\d{8}|[XYZ]\d{7})[A-Z]$/', $value) === 1) {
            return Dni::isValid($value);
        }

        if (preg_match('/^([ABCDEFGHJKLMNPQRSUVW])(\d{7})([0-9A-J])$/', $value, $m) !== 1) {
            return false;
        }

        [, $first, $digits, $control] = $m;
        $digit = self::controlDigit($digits);
        $letter = self::CONTROL_LETTERS[$digit];

        if (in_array($first, self::LETTER_CONTROL, true)) {
            return $control === $letter;
        }

        if (in_array($first, self::DIGIT_CONTROL, true)) {
            return $control === (string) $digit;
        }

        return $control === (string) $digit || $control === $letter;
    }

    public static function controlDigit(string $digits): int
    {
        $sum = 0;
        foreach (str_split($digits) as $i => $char) {
            $n = (int) $char;
            if ($i % 2 === 0) { // odd positions (1st, 3rd...) are doubled
                $n *= 2;
                $n = intdiv($n, 10) + $n % 10;
            }
            $sum += $n;
        }

        return (10 - $sum % 10) % 10;
    }
}
