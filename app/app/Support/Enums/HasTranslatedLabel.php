<?php

namespace App\Support\Enums;

/**
 * Gives a backed enum a translated label. The enum must declare
 * `const LANG = '<file>.<group>'`; the label key is LANG.'.'.value.
 */
trait HasTranslatedLabel
{
    public function label(): string
    {
        return (string) __(self::LANG.'.'.$this->value);
    }

    /**
     * @return array<string, string> value => label, for <select> options
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[(string) $case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => (string) $case->value, self::cases());
    }
}
