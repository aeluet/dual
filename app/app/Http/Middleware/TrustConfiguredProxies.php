<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * SEC-02 / M5 (ADR-0017): trusts X-Forwarded-* only from the IPs in
 * config('dual.security.trusted_proxies') (TRUSTED_PROXIES). Read per request, because the
 * config is not loaded yet when bootstrap/app.php builds the middleware stack. "*" is never
 * honoured (and blocks the boot outside local, EnsureRequiredKeys).
 */
class TrustConfiguredProxies extends TrustProxies
{
    /** @return array<int, string> */
    protected function proxies()
    {
        return array_values(array_filter(
            array_map(trim(...), explode(',', (string) config('dual.security.trusted_proxies'))),
            fn (string $ip): bool => $ip !== '' && $ip !== '*' && $ip !== '**',
        ));
    }
}
