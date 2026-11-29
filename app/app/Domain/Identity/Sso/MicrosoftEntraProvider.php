<?php

namespace App\Domain\Identity\Sso;

use GuzzleHttp\RequestOptions;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\ProviderInterface;
use Laravel\Socialite\Two\User;

/**
 * E16 · RF-AUT-09 alternative IdP (ADR-0022): Microsoft Entra ID (Azure AD), single tenant.
 * The authorize/token endpoints are those of the configured tenant, so accounts of other tenants
 * (and personal Microsoft accounts) are refused by Microsoft itself; "common", "organizations"
 * and "consumers" are rejected by SsoProviderFactory. The profile comes from Microsoft Graph /me.
 */
class MicrosoftEntraProvider extends AbstractProvider implements ProviderInterface
{
    /** @var list<string> */
    protected $scopes = ['openid', 'profile', 'email', 'User.Read'];

    protected $scopeSeparator = ' ';

    protected string $tenant = '';

    public function forTenant(string $tenant): static
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function tenant(): string
    {
        return $this->tenant;
    }

    protected function getAuthUrl($state): string
    {
        return $this->buildAuthUrlFromBase('https://login.microsoftonline.com/'.rawurlencode($this->tenant).'/oauth2/v2.0/authorize', $state);
    }

    protected function getTokenUrl(): string
    {
        return 'https://login.microsoftonline.com/'.rawurlencode($this->tenant).'/oauth2/v2.0/token';
    }

    /**
     * @param  string  $token
     * @return array<string, mixed>
     */
    protected function getUserByToken($token): array
    {
        $response = $this->getHttpClient()->get('https://graph.microsoft.com/v1.0/me', [
            RequestOptions::QUERY => ['$select' => 'id,displayName,mail,userPrincipalName'],
            RequestOptions::HEADERS => ['Accept' => 'application/json', 'Authorization' => 'Bearer '.$token],
        ]);

        /** @var array<string, mixed> $user */
        $user = json_decode((string) $response->getBody(), true) ?: [];

        return $user;
    }

    /** @param  array<string, mixed>  $user */
    protected function mapUserToObject(array $user): User
    {
        $email = $user['mail'] ?? $user['userPrincipalName'] ?? null;

        return (new User)->setRaw($user)->map([
            'id' => $user['id'] ?? null,
            'name' => $user['displayName'] ?? null,
            'email' => is_string($email) ? $email : null,
        ]);
    }
}
