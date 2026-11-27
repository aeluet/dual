<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A2 / SEC-03 (ADR-0017): there is no "remember me". A forged `remember` field is dropped
 * before Fortify reads it, so no recaller cookie is ever issued (it would skip the 120 min
 * inactivity timeout and the 2FA challenge).
 */
class IgnoreRememberMe
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->request->remove('remember');
        $request->query->remove('remember');
        if ($request->isJson()) {
            $request->json()->remove('remember');
        }

        return $next($request);
    }
}
