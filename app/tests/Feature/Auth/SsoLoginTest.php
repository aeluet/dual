<?php

use App\Domain\Identity\Sso\MicrosoftEntraProvider;
use App\Domain\Identity\Sso\SsoProviderFactory;
use App\Http\Middleware\EnsureTwoFactorForAdmins;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

/*
| E16 · RF-AUT-09 (ADR-0022): SSO with the centre accounts, behind dual.features.sso and
| DUAL_SSO_ALLOWED_DOMAIN. Socialite is mocked: no network.
*/
function enableSso(string $provider = 'google'): void
{
    config([
        'dual.features.sso' => true,
        'dual.sso.provider' => $provider,
        'dual.sso.allowed_domain' => 'maltuna.eus',
        'dual.sso.google' => ['client_id' => 'gid', 'client_secret' => 'gsecret', 'redirect' => 'http://localhost/auth/sso/callback'],
        'dual.sso.microsoft' => ['client_id' => 'mid', 'client_secret' => 'msecret', 'tenant' => 'centre-tenant-id', 'redirect' => 'http://localhost/auth/sso/callback'],
    ]);
}

/** @param  array<string, mixed>  $raw */
function ssoIdentity(string $email, array $raw = [], string $id = 'google-sub-1'): SocialiteUser
{
    return (new SocialiteUser)->setRaw($raw + ['sub' => $id, 'email' => $email, 'email_verified' => true, 'hd' => 'maltuna.eus'])
        ->map(['id' => $id, 'email' => $email, 'name' => 'Ikastetxeko Kontua']);
}

function mockSso(SocialiteUser|Throwable $result, string $class = GoogleProvider::class): void
{
    $provider = Mockery::mock($class);
    $provider->shouldReceive('scopes', 'with', 'enablePKCE', 'forTenant')->andReturnSelf();
    $result instanceof Throwable
        ? $provider->shouldReceive('user')->andThrow($result)
        : $provider->shouldReceive('user')->andReturn($result);
    Socialite::shouldReceive('buildProvider')->andReturn($provider);
}

it('is off by default: no button and 404 routes', function () {
    expect(config('dual.features.sso'))->toBeFalse()->and(SsoProviderFactory::enabled())->toBeFalse();

    $this->get(route('login'))->assertOk()->assertDontSee(__('sso.button.google'));
    $this->get(route('sso.redirect'))->assertNotFound();
    $this->get(route('sso.callback'))->assertNotFound();
});

it('also needs the allowed domain and the credentials before it is enabled', function () {
    enableSso();
    config(['dual.sso.allowed_domain' => null]);
    expect(SsoProviderFactory::enabled())->toBeFalse();

    enableSso();
    config(['dual.sso.google.client_secret' => null]);
    expect(SsoProviderFactory::enabled())->toBeFalse();

    enableSso('microsoft');
    config(['dual.sso.microsoft.tenant' => 'common']);
    expect(SsoProviderFactory::enabled())->toBeFalse();
});

it('shows the button on the login page only with the flag on', function () {
    enableSso();

    $this->get(route('login'))->assertOk()->assertSee(__('sso.button.google'))->assertSee('@maltuna.eus');
});

it('redirects to Google with state, PKCE (S256) and the hosted domain', function () {
    enableSso();

    $response = $this->get(route('sso.redirect'))->assertRedirect();
    $url = (string) $response->headers->get('Location');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith('https://accounts.google.com/')
        ->and($query['hd'])->toBe('maltuna.eus')
        ->and($query['code_challenge_method'])->toBe('S256')
        ->and($query['code_challenge'])->not->toBeEmpty()
        ->and($query['state'])->toBe(session('state'))
        ->and(session('code_verifier'))->not->toBeEmpty()
        ->and($query['code_challenge'])->toBe(rtrim(strtr(base64_encode(hash('sha256', (string) session('code_verifier'), true)), '+/', '-_'), '='));
});

it('redirects to the centre Entra ID tenant with state and PKCE (Microsoft)', function () {
    enableSso('microsoft');

    $url = (string) $this->get(route('sso.redirect'))->headers->get('Location');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith('https://login.microsoftonline.com/centre-tenant-id/oauth2/v2.0/authorize')
        ->and($query['code_challenge_method'])->toBe('S256')
        ->and($query['state'])->toBe(session('state'));
});

it('refuses a callback whose state does not match (CSRF)', function () {
    enableSso();
    $user = User::factory()->tutor()->create(['email' => 'miren@maltuna.eus']);

    $this->withSession(['state' => 'expected-state'])
        ->get(route('sso.callback', ['state' => 'forged', 'code' => 'x']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');
    $this->assertGuest();
    expect($user->fresh()->sso_subject)->toBeNull();
});

it('logs in an existing active tutor and links the IdP subject', function () {
    enableSso();
    $tutor = User::factory()->tutor()->create(['email' => 'miren@maltuna.eus']);
    mockSso(ssoIdentity('Miren@Maltuna.eus'));

    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($tutor);
    expect($tutor->fresh()->sso_provider)->toBe('google')
        ->and($tutor->fresh()->sso_subject)->toBe('google-sub-1')
        ->and($tutor->fresh()->last_login_at)->not->toBeNull();
});

it('refuses what it must never accept', function (string $email, array $raw) {
    enableSso();
    User::factory()->tutor()->create(['email' => 'miren@maltuna.eus']);
    User::factory()->tutor()->inactive()->create(['email' => 'invited@maltuna.eus']);
    User::factory()->tutor()->create(['email' => 'ane@gmail.com']);
    mockSso(ssoIdentity($email, $raw));
    $before = User::query()->count();

    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['sso' => __('sso.failed')]);

    $this->assertGuest();
    expect(User::query()->count())->toBe($before)                       // never creates users
        ->and(User::query()->whereNotNull('sso_subject')->count())->toBe(0);
})->with([
    'domain not allowed' => ['ane@gmail.com', ['hd' => null]],
    'look-alike domain' => ['miren@maltuna.eus.evil.example', ['hd' => 'maltuna.eus.evil.example']],
    'hd claim of another Workspace' => ['miren@maltuna.eus', ['hd' => 'other.eus']],
    'no hd claim (consumer account)' => ['miren@maltuna.eus', ['hd' => null]],
    'e-mail not verified' => ['miren@maltuna.eus', ['email_verified' => false]],
    'unknown user' => ['nobody@maltuna.eus', []],
    'inactive user' => ['invited@maltuna.eus', []],
]);

it('refuses a different IdP subject once the account is linked', function () {
    enableSso();
    $tutor = User::factory()->tutor()->create(['email' => 'miren@maltuna.eus']);
    $tutor->forceFill(['sso_provider' => 'google', 'sso_subject' => 'original-sub'])->save();
    mockSso(ssoIdentity('miren@maltuna.eus', id: 'someone-else'));

    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))->assertSessionHasErrors('sso');

    $this->assertGuest();
    expect($tutor->fresh()->sso_subject)->toBe('original-sub');
});

it('still requires the TOTP challenge for an admin with 2FA (the IdP does not replace it)', function () {
    enableSso();
    $admin = User::factory()->admin()->withTwoFactor()->create(['email' => 'admin@maltuna.eus']);
    mockSso(ssoIdentity('admin@maltuna.eus'));

    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
    expect(session('login.id'))->toBe($admin->id)
        ->and(session(EnsureTwoFactorForAdmins::SESSION_KEY))->toBeNull();
    $this->get(route('home'))->assertRedirect(route('login'));
});

it('sends an admin without 2FA to set it up first', function () {
    enableSso();
    User::factory()->admin()->withoutTwoFactor()->create(['email' => 'admin@maltuna.eus']);
    mockSso(ssoIdentity('admin@maltuna.eus'));

    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']));

    $this->get(route('home'))->assertRedirect(route('two-factor.setup'));
});

it('treats an IdP error or a provider failure as a generic refusal', function () {
    enableSso();
    $this->get(route('sso.callback', ['error' => 'access_denied']))->assertSessionHasErrors('sso');

    mockSso(new InvalidStateException);
    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))->assertSessionHasErrors('sso');

    mockSso(new RuntimeException('network'));
    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))->assertSessionHasErrors('sso');
    $this->assertGuest();
});

it('links Microsoft accounts of the allowed domain without an hd claim', function () {
    enableSso('microsoft');
    $tutor = User::factory()->tutor()->create(['email' => 'miren@maltuna.eus']);
    $identity = (new SocialiteUser)->setRaw(['id' => 'entra-oid', 'mail' => 'miren@maltuna.eus'])->map(['id' => 'entra-oid', 'email' => 'miren@maltuna.eus']);
    mockSso($identity, MicrosoftEntraProvider::class);

    $this->get(route('sso.callback', ['state' => 's', 'code' => 'c']))->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($tutor);
    expect($tutor->fresh()->sso_provider)->toBe('microsoft');
});

it('is only for guests', function () {
    enableSso();
    $this->actingAs(User::factory()->tutor()->create())->get(route('sso.redirect'))->assertRedirect('/');
});
