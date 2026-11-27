<?php

use App\Http\Middleware\EnsureTwoFactorForAdmins;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\IgnoreRememberMe;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottlePasswordResetLinks;
use App\Http\Middleware\TrustConfiguredProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Session\Middleware\AuthenticateSession;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Listeners live next to their domain (docs/CONVENTIONS.md §2) and are auto-discovered.
    ->withEvents(discover: [
        __DIR__.'/../app/Listeners',
        __DIR__.'/../app/Domain/*/Listeners',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // SEC-02 / M5: trustProxies from config('dual.security.trusted_proxies'), read per request.
        $middleware->replace(TrustProxies::class, TrustConfiguredProxies::class);

        // SEC-16 on every response (including errors and /up).
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            SetLocale::class,
            ThrottlePasswordResetLinks::class,
            IgnoreRememberMe::class,       // A2: no "remember me" (SEC-03)
            AuthenticateSession::class,    // B1: a password change ends the other sessions
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'active' => EnsureUserIsActive::class,
            'two-factor.admin' => EnsureTwoFactorForAdmins::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never put request input (passwords, DNI) in logs.
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'dni', 'token']);
    })->create();
