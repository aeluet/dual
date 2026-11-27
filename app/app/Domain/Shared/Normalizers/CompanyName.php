<?php

namespace App\Domain\Shared\Normalizers;

/**
 * Company names for matching (A-9): folded and without the trailing legal form.
 */
final class CompanyName
{
    /**
     * Legal forms written without dots or spaces, longest first.
     *
     * @var list<string>
     */
    private const LEGAL_FORMS = [
        'sociedadcooperativa', 'sociedadlimitada', 'sociedadanonima',
        'scoopl', 'scoop', 'scoopv', 'koop', 'coop',
        'slu', 'sll', 'slp', 'sl', 'sau', 'sal', 'sa', 'sc', 'cb',
    ];

    public static function normalize(?string $value): string
    {
        $name = Text::fold($value);
        $name = Text::squish((string) preg_replace('/[^a-z0-9 ]+/', ' ', str_replace('.', '. ', $name)));

        $previous = null;
        while ($previous !== $name) {
            $previous = $name;
            $name = self::stripTrailingLegalForm($name);
        }

        return $name;
    }

    private static function stripTrailingLegalForm(string $name): string
    {
        $words = explode(' ', $name);

        // Try the last 1..3 words glued together ("s coop", "sociedad limitada", "s l u").
        for ($take = min(3, count($words) - 1); $take >= 1; $take--) {
            $tail = implode('', array_slice($words, -$take));
            if (in_array($tail, self::LEGAL_FORMS, true)) {
                return implode(' ', array_slice($words, 0, -$take));
            }
        }

        return $name;
    }
}
