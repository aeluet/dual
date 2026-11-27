<?php

namespace App\Domain\Shared\Normalizers;

/**
 * Spanish DNI and NIE (RF-ALT-03, spec §7.1).
 *  - DNI: 8 digits + control letter.
 *  - NIE: X/Y/Z + 7 digits + control letter (X=0, Y=1, Z=2).
 */
final class Dni
{
    public const LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    public static function normalize(?string $value): string
    {
        return Text::compactUpper($value);
    }

    public static function isValid(?string $value): bool
    {
        $value = self::normalize($value);

        if (preg_match('/^(\d{8}|[XYZ]\d{7})([A-Z])$/', $value, $m) !== 1) {
            return false;
        }

        return self::controlLetter($m[1]) === $m[2];
    }

    public static function isNie(?string $value): bool
    {
        return preg_match('/^[XYZ]/', self::normalize($value)) === 1;
    }

    /**
     * @param  string  $body  8 digits, or X/Y/Z + 7 digits, without the control letter
     */
    public static function controlLetter(string $body): string
    {
        $body = self::normalize($body);
        $number = (int) strtr($body, ['X' => '0', 'Y' => '1', 'Z' => '2']);

        return self::LETTERS[$number % 23];
    }
}
