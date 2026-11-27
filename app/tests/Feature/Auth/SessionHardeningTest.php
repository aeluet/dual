<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Middleware\EnsureTwoFactorForAdmins;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/*
| A2 / B1 · ADR-0017: no "remember me" (SEC-03: 120 min of inactivity, 2FA every session);
| the 2FA middleware checks that THIS session passed the challenge; password changes
| rotate the remember token and end the other sessions.
*/

it('has no "remember me" on the login page', function () {
    $this->get('/login')->assertOk()->assertDontSee('name="remember"', false);
});

it('ignores "remember" on login: no recaller cookie, no remember token', function () {
    $user = User::factory()->tutor()->create(['remember_token' => null]);

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password-de-prueba', 'remember' => 'on']);

    $response->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
    $recallers = collect($response->headers->getCookies())->filter(fn ($c) => str_starts_with($c->getName(), 'remember_'));
    expect($recallers)->toBeEmpty()
        ->and($user->fresh()->remember_token)->toBeNull();
});

it('sends an admin session that did not pass the 2FA challenge back to the challenge', function () {
    $admin = User::factory()->admin()->create();

    // authenticated (e.g. by a recaller cookie) but no challenge in this session
    $this->be($admin);
    $this->get('/')->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
    $this->get(route('two-factor.login'))->assertOk();
});

it('does not accept the 2FA mark of another user', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    $this->be($admin)->withSession([EnsureTwoFactorForAdmins::SESSION_KEY => $other->id]);
    $this->get('/')->assertRedirect(route('two-factor.login'));
});

it('marks the session after a valid TOTP code and lets the admin in', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password-de-prueba'])
        ->assertRedirect('/two-factor-challenge');

    $code = app(Google2FA::class)->getCurrentOtp(decrypt((string) $admin->two_factor_secret));

    $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/');
    $this->assertAuthenticatedAs($admin);
    expect(session(EnsureTwoFactorForAdmins::SESSION_KEY))->toBe($admin->id);

    $this->get('/')->assertOk();
});

it('also requires the challenge on the 2FA set-up page once 2FA is confirmed', function () {
    $admin = User::factory()->admin()->create();

    $this->be($admin);
    $this->get(route('two-factor.setup'))->assertRedirect(route('two-factor.login'));
});

it('rotates the remember token when the password is updated', function () {
    $user = User::factory()->tutor()->create(['remember_token' => 'old-token']);
    $this->actingAs($user);

    app(UpdateUserPassword::class)->update($user, [
        'current_password' => 'password-de-prueba',
        'password' => 'pasahitz-berri-luzea-1',
        'password_confirmation' => 'pasahitz-berri-luzea-1',
    ]);

    expect($user->fresh()->remember_token)->not->toBe('old-token')->not->toBeNull();
});

it('ends the other database sessions of the user when the password changes (B1)', function (string $how) {
    config(['session.driver' => 'database']);
    $user = User::factory()->tutor()->create();
    $other = User::factory()->tutor()->create();
    $ids = ['s-1' => str_repeat('a', 40), 's-2' => str_repeat('b', 40), 's-3' => str_repeat('c', 40)];
    foreach (['s-1' => $user->id, 's-2' => $user->id, 's-3' => $other->id] as $key => $userId) {
        DB::table('sessions')->insert(['id' => $ids[$key], 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
    }
    $this->actingAs($user);
    $this->app['session']->setId($ids['s-1']);

    $input = ['password' => 'pasahitz-berri-luzea-1', 'password_confirmation' => 'pasahitz-berri-luzea-1'];
    if ($how === 'update') {
        app(UpdateUserPassword::class)->update($user, $input + ['current_password' => 'password-de-prueba']);
        expect(DB::table('sessions')->orderBy('id')->pluck('id')->all())->toBe([$ids['s-1'], $ids['s-3']]);
    } else {
        app(ResetUserPassword::class)->reset($user, $input);
        expect(DB::table('sessions')->pluck('id')->all())->toBe([$ids['s-3']]);
    }
})->with(['update', 'reset']);

it('logs out the other sessions on the next request after a password change (AuthenticateSession, B1)', function () {
    $user = User::factory()->tutor()->create();

    $this->actingAs($user)->get('/')->assertOk();
    $user->forceFill(['password' => Hash::make('beste-pasahitz-luzea')])->save();

    $this->get('/')->assertRedirect('/login');
});
