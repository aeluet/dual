<?php

namespace App\Domain\Identity\Sso;

use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\GoogleProvider;

/**
 * E16 · RF-AUT-09 (ADR-0022): the configured OAuth2/OIDC provider, always with state (CSRF,
 * kept in the session by Socialite and compared with hash_equals) and PKCE (S256 code challenge,
 * verifier kept in the session and sent with the token request).
 *
 * SSO is available only when the feature flag is on AND an allowed domain is configured AND the
 * provider is supported and fully configured; otherwise its routes answer 404 and the login page
 * shows no button.
 */
final class SsoProviderFactory
{
    public const PROVIDERS = ['google', 'microsoft'];

    /** Multi-tenant Entra endpoints: refused, the tenant must be the centre's. */
    private const OPEN_TENANTS = ['common', 'organizations', 'consumers'];

    public static function enabled(): bool
    {
        if (! config('dual.features.sso') || self::allowedDomain() === null || ! in_array(self::provider(), self::PROVIDERS, true)) {
            return false;
        }

        $config = (array) config('dual.sso.'.self::provider(), []);
        if (empty($config['client_id']) || empty($config['client_secret'])) {
            return false;
        }

        return self::provider() !== 'microsoft'
            || (! empty($config['tenant']) && ! in_array(strtolower((string) $config['tenant']), self::OPEN_TENANTS, true));
    }

    public static function provider(): string
    {
        return strtolower((string) config('dual.sso.provider', 'google'));
    }

    /** The only e-mail domain accepted, lower case, without "@" (C-15 pending). */
    public static function allowedDomain(): ?string
    {
        $domain = strtolower(ltrim(trim((string) config('dual.sso.allowed_domain', '')), '@'));

        return $domain === '' ? null : $domain;
    }

    public function make(): AbstractProvider
    {
        $name = self::provider();
        $config = (array) config('dual.sso.'.$name, []);

        if ($name === 'microsoft') {
            /** @var MicrosoftEntraProvider $provider */
            $provider = Socialite::buildProvider(MicrosoftEntraProvider::class, $config);
            $provider->forTenant((string) $config['tenant']);
        } else {
            $provider = Socialite::buildProvider(GoogleProvider::class, $config);
            // hd = hint for the Workspace domain; the claim is checked again on the way back.
            $provider->scopes(['openid', 'email', 'profile'])->with(['hd' => (string) self::allowedDomain(), 'prompt' => 'select_account']);
        }

        return $provider->enablePKCE();
    }
}
