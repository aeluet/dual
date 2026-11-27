<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-16 security headers. CSP decided in ADR-04 (docs/adr/0004-csp-alpine.md):
 * nonce-based, no 'unsafe-eval' and no 'unsafe-inline' — Alpine runs with the CSP
 * evaluator installed in resources/js/alpine-csp.js.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;

        if (config('dual.security.csp.enabled', true)) {
            $header = config('dual.security.csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($header, $this->policy($nonce));
        }

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('X-XSS-Protection', '0'); // C-13: obsolete header explicitly disabled
        $headers->remove('X-Powered-By');

        if ($request->isSecure() || app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $hot = $this->viteDevServer();
        $scriptSrc = trim("'self' 'nonce-{$nonce}' {$hot['http']}");
        $styleSrc = trim("'self' 'nonce-{$nonce}' {$hot['http']}");
        $connectSrc = trim("'self' {$hot['http']} {$hot['ws']}");

        return implode('; ', [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "img-src 'self' data:",
            "font-src 'self' {$hot['http']}",
            "connect-src {$connectSrc}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    /**
     * Only in local development with `npm run dev`: allow the Vite dev server origin.
     *
     * @return array{http: string, ws: string}
     */
    private function viteDevServer(): array
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return ['http' => '', 'ws' => ''];
        }

        $url = trim((string) file_get_contents(public_path('hot')));
        $parts = parse_url($url);
        $origin = ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? 'localhost').(isset($parts['port']) ? ':'.$parts['port'] : '');

        return ['http' => $origin, 'ws' => str_replace(['http://', 'https://'], ['ws://', 'wss://'], $origin)];
    }
}
