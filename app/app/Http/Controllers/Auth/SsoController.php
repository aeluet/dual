<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\LinkSsoAccount;
use App\Domain\Identity\Exceptions\SsoLoginRefused;
use App\Domain\Identity\Sso\SsoProviderFactory;
use App\Http\Controllers\Controller;
use App\Support\Logging\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * E16 · RF-AUT-09 (ADR-0022): "Entrar con la cuenta del centro". Guest-only, behind
 * dual.features.sso + DUAL_SSO_ALLOWED_DOMAIN (404 otherwise).
 *
 *  - redirect: state + PKCE stored in the session by Socialite, then off to the IdP;
 *  - callback: state checked, code exchanged with the PKCE verifier, the identity linked to an
 *    EXISTING active account (LinkSsoAccount). Then exactly as a password login:
 *      · a user with confirmed TOTP goes to the 2FA challenge (Fortify, login.id in session) —
 *        the IdP does not replace the app's 2FA (admins must still pass it, SEC-09);
 *      · an admin without 2FA is sent to set it up by EnsureTwoFactorForAdmins;
 *      · the session id is regenerated (no fixation).
 *  Any failure shows the same generic message; the reason goes only to the security log.
 */
class SsoController extends Controller
{
    public function redirect(SsoProviderFactory $providers): SymfonyRedirect
    {
        abort_unless(SsoProviderFactory::enabled(), 404);

        return $providers->make()->redirect();
    }

    public function callback(Request $request, SsoProviderFactory $providers, LinkSsoAccount $link): RedirectResponse
    {
        abort_unless(SsoProviderFactory::enabled(), 404);
        $provider = SsoProviderFactory::provider();

        if ($request->filled('error')) {
            return $this->refuse('idp_error');
        }

        try {
            $identity = $providers->make()->user();
        } catch (InvalidStateException) {
            return $this->refuse('invalid_state');
        } catch (Throwable) {
            return $this->refuse('provider_error');
        }

        try {
            $user = $link($provider, $identity);
        } catch (SsoLoginRefused $e) {
            return $this->refuse($e->reason, $e->userId);
        }

        $request->session()->regenerate();

        if ($user->hasConfirmedTwoFactor()) {
            $request->session()->put(['login.id' => $user->getAuthIdentifier(), 'login.remember' => false]);
            SecurityLog::event('sso_two_factor_challenge', ['user_id' => $user->id, 'provider' => $provider]);

            return redirect()->route('two-factor.login');
        }

        Auth::guard('web')->login($user);
        SecurityLog::event('sso_login', ['user_id' => $user->id, 'provider' => $provider]);

        return redirect()->intended(route('home'));
    }

    private function refuse(string $reason, ?int $userId = null): RedirectResponse
    {
        SecurityLog::event('sso_failed', array_filter([
            'reason' => $reason,
            'provider' => SsoProviderFactory::provider(),
            'user_id' => $userId,
        ], fn (mixed $v): bool => $v !== null));

        return redirect()->route('login')->withErrors(['sso' => __('sso.failed')]);
    }
}
