<?php

namespace App\Support\Logging;

/**
 * Masks DNI/NIE values and email addresses in log messages and context (SEC-21, RNF-07).
 */
final class MaskPersonalData
{
    private const DNI_PATTERN = '/\b(?:\d{8}|[XYZxyz]\d{7})[A-Za-z]\b/';

    private const EMAIL_PATTERN = '/([\p{L}\p{N}._%+\-])[\p{L}\p{N}._%+\-]*@([\p{L}\p{N}.\-]+\.[\p{L}]{2,})/u';

    public static function string(string $value): string
    {
        $value = (string) preg_replace(self::DNI_PATTERN, '[DNI]', $value);

        return (string) preg_replace(self::EMAIL_PATTERN, '$1•••@$2', $value);
    }

    /** "ane@example.com" → "a•••@example.com" (also used in UX-04 confirmations). */
    public static function email(string $email): string
    {
        return self::string($email);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function array(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), ['dni', 'nie', 'dni_hash', 'password', 'token', 'phone'], true)) {
                $data[$key] = '[redacted]';
            } elseif (is_string($value)) {
                $data[$key] = self::string($value);
            } elseif (is_array($value)) {
                $data[$key] = self::array($value);
            }
        }

        return $data;
    }
}
