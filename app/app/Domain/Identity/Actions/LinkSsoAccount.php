<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Exceptions\SsoLoginRefused;
use App\Domain\Identity\Sso\SsoProviderFactory;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * E16 · RF-AUT-09 (ADR-0022): resolves the account of an SSO login. It NEVER creates a user.
 *
 *  1. the IdP e-mail must be verified and belong to the allowed domain (exact match after "@");
 *     for Google Workspace the "hd" claim must also be that domain (a gmail.com or another
 *     Workspace account is refused even if its address looks right);
 *  2. an account with that e-mail must already exist and be active (invited users are inactive
 *     until they set their password, A-1);
 *  3. first SSO login → the IdP subject is linked to the account; afterwards it must match (an
 *     e-mail reassigned at the IdP to another person cannot take over the account).
 *
 * @throws SsoLoginRefused (the reason is for the security log only)
 */
final class LinkSsoAccount
{
    public function __invoke(string $provider, SocialiteUser $identity): User
    {
        $domain = SsoProviderFactory::allowedDomain();
        $email = Str::lower(trim((string) $identity->getEmail()));
        $subject = (string) $identity->getId();
        $raw = method_exists($identity, 'getRaw') ? (array) $identity->getRaw() : [];

        if ($domain === null || $email === '' || $subject === '') {
            throw new SsoLoginRefused('incomplete_identity');
        }
        if (Str::afterLast($email, '@') !== $domain || substr_count($email, '@') !== 1) {
            throw new SsoLoginRefused('domain_not_allowed');
        }
        if ($provider === 'google') {
            if (Str::lower((string) ($raw['hd'] ?? '')) !== $domain) {
                throw new SsoLoginRefused('hosted_domain_mismatch');
            }
            if (($raw['email_verified'] ?? false) !== true && ($raw['email_verified'] ?? null) !== 'true') {
                throw new SsoLoginRefused('email_not_verified');
            }
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            throw new SsoLoginRefused('unknown_user');
        }
        if (! $user->active) {
            throw new SsoLoginRefused('inactive_user', $user->id);
        }

        if ($user->sso_subject === null) {
            $taken = User::query()->where('sso_provider', $provider)->where('sso_subject', $subject)->exists();
            if ($taken) {
                throw new SsoLoginRefused('subject_linked_elsewhere', $user->id);
            }
            $user->forceFill(['sso_provider' => $provider, 'sso_subject' => $subject, 'sso_linked_at' => CarbonImmutable::now()])->save();
            SecurityLog::event('sso_linked', ['user_id' => $user->id, 'provider' => $provider]);
        } elseif ($user->sso_provider !== $provider || ! hash_equals($user->sso_subject, $subject)) {
            throw new SsoLoginRefused('subject_mismatch', $user->id);
        }

        return $user;
    }
}
