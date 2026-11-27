<?php

use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes — see docs/CONVENTIONS.md §Routes
|--------------------------------------------------------------------------
| Fortify registers login/logout/password/2FA routes itself (config/fortify.php).
| Only login, password recovery, invitations, the legal notice and the locale
| switch are reachable without authentication (SEC-10).
|
| Area files (prefix + name + role middleware are applied here):
|   routes/admin.php   → /admin/*   name admin.*   role:admin
|   routes/tutor.php   → /tutor/*   name tutor.*   role:tutor
|   routes/student.php → /student/* name student.* role:student
|   routes/shared.php  → multi-role routes; authorisation by Policies only
| Each epic adds its own file inside routes/<area>/*.php (auto-loaded) to avoid merge conflicts.
*/

Route::post('/locale', LocaleController::class)->name('locale.update');
Route::view('/legal', 'legal')->name('legal');

// RF-AUT-04: signed, one-time activation links (token checked against its hash).
Route::middleware(['guest', 'signed'])->group(function (): void {
    Route::get('/invitations/{invitation}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{invitation}', [InvitationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('invitations.accept');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/two-factor', TwoFactorSetupController::class)->name('two-factor.setup');
    Route::post('/session/keepalive', fn () => response()->noContent())->name('session.keepalive');

    Route::middleware('two-factor.admin')->group(function (): void {
        Route::get('/', HomeController::class)->name('home');

        Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(base_path('routes/admin.php'));
        Route::prefix('tutor')->name('tutor.')->middleware('role:tutor')->group(base_path('routes/tutor.php'));
        Route::prefix('student')->name('student.')->middleware('role:student')->group(base_path('routes/student.php'));
        Route::group([], base_path('routes/shared.php'));
    });
});

// Local-only developer pages (styleguide, CSP spike). Never registered in other environments.
if (app()->isLocal()) {
    Route::prefix('dev')->name('dev.')->group(base_path('routes/dev.php'));
}
