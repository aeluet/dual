<?php

namespace App\Support\Boot;

use RuntimeException;

/**
 * SEC-01: refuse to serve requests without the mandatory secrets, or with debug on in production.
 */
final class EnsureRequiredKeys
{
    /**
     * @return list<string> problems found (empty = OK)
     */
    public static function problems(?string $appKey, ?string $dniHashKey, string $environment, bool $debug): array
    {
        $problems = [];

        if (blank($appKey)) {
            $problems[] = 'APP_KEY is missing.';
        }

        if (blank($dniHashKey)) {
            $problems[] = 'DNI_HASH_KEY is missing.';
        } elseif ($dniHashKey === $appKey) {
            $problems[] = 'DNI_HASH_KEY must be different from APP_KEY (ADR-12).';
        }

        if ($environment === 'production' && $debug) {
            $problems[] = 'APP_DEBUG must be false in production.';
        }

        return $problems;
    }

    public static function check(): void
    {
        $problems = self::problems(
            (string) config('app.key'),
            (string) config('dual.security.dni_hash_key'),
            (string) config('app.env'),
            (bool) config('app.debug'),
        );

        if ($problems !== []) {
            throw new RuntimeException('Insecure configuration: '.implode(' ', $problems));
        }
    }
}
