<?php

use App\Http\Controllers\Auth\SsoController;
use Illuminate\Support\Facades\Route;

/*
| E16 · RF-AUT-09 (ADR-0022): SSO with the centre accounts. These two routes are PUBLIC (guest):
| this file is auto-loaded inside the authenticated group of routes/web.php, so the group's
| middleware is removed here explicitly instead of editing web.php. The controller answers 404
| unless dual.features.sso is on and DUAL_SSO_ALLOWED_DOMAIN is set.
*/
Route::withoutMiddleware(['auth', 'active', 'two-factor.admin'])
    ->middleware(['guest', 'throttle:10,1'])
    ->prefix('auth/sso')
    ->name('sso.')
    ->group(function (): void {
        Route::get('/redirect', [SsoController::class, 'redirect'])->name('redirect');
        Route::get('/callback', [SsoController::class, 'callback'])->name('callback');
    });
