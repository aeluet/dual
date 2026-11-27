<?php

namespace App\Domain\Shared\Normalizers;

/**
 * Person names (spec §7.2): comparisons are made on a folded form
 * (lower case, no accents, collapsed spaces).
 */
final class PersonName
{
    public static function normalize(?string $value): string
    {
        $folded = Text::fold($value);

        return Text::squish((string) preg_replace('/\s*,\s*/', ', ', $folded));
    }

    /**
     * Key used to match calendar rows against students: "last1 last2, first".
     */
    public static function matchKey(?string $lastName1, ?string $lastName2, ?string $firstName): string
    {
        $lastNames = Text::squish(trim((string) $lastName1).' '.trim((string) $lastName2));

        return self::normalize($lastNames.', '.$firstName);
    }

    /** Display clean-up only: collapses whitespace, keeps case and accents. */
    public static function clean(?string $value): string
    {
        return Text::squish($value);
    }
}
