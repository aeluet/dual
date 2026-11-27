<?php

namespace App\Support\Boot;

use RuntimeException;

/**
 * SEC-01: refuse to serve requests without the mandatory secrets, or with debug on outside
 * local/testing (B10). SEC-02 / M5: TRUSTED_PROXIES must list concrete IPs, never "*".
 */
final class EnsureRequiredKeys
{
    /**
     * @return list<string> problems found (empty = OK)
     */
    public static function problems(?string $appKey, ?string $dniHashKey, string $environment, bool $debug, ?string $trustedProxies = null): array
    {
        $problems = [];
        $relaxed = in_array($environment, ['local', 'testing'], true);

        if (blank($appKey)) {
            $problems[] = 'APP_KEY is missing.';
        }

        if (blank($dniHashKey)) {
            $problems[] = 'DNI_HASH_KEY is missing.';
        } elseif ($dniHashKey === $appKey) {
            $problems[] = 'DNI_HASH_KEY must be different from APP_KEY (ADR-12).';
        }

        if ($debug && ! $relaxed) {
            $problems[] = 'APP_DEBUG must be false outside local and testing.';
        }

        $proxies = array_map(trim(...), explode(',', (string) $trustedProxies));
        if (! $relaxed && array_intersect($proxies, ['*', '**']) !== []) {
            $problems[] = 'TRUSTED_PROXIES must list concrete IPs, never "*".';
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
            config('dual.security.trusted_proxies'),
        );

        if ($problems !== []) {
            throw new RuntimeException('Insecure configuration: '.implode(' ', $problems));
        }
    }
}
