<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

it('renders the login page with the security headers (SEC-16)', function () {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-XSS-Protection', '0')
        ->assertHeader('Permissions-Policy');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("font-src 'self'")
        ->toContain("img-src 'self' data:")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'/")
        ->not->toContain('unsafe-eval')
        ->not->toContain('unsafe-inline');
});

it('logs an active user in and regenerates the session', function () {
    $user = User::factory()->tutor()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password-de-prueba'])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('rejects wrong passwords', function () {
    $user = User::factory()->tutor()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not let inactive (invited) users log in', function () {
    $user = User::factory()->tutor()->create(['active' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password-de-prueba'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('throttles login to 5 attempts per minute (SEC-07)', function () {
    RateLimiter::clear('x');
    $user = User::factory()->tutor()->create();

    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password-de-prueba'])
        ->assertStatus(429);
    $this->assertGuest();
});

it('logs out invalidating the session', function () {
    $user = User::factory()->tutor()->create();
    $this->actingAs($user)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

it('redirects guests to the login page', function () {
    $this->get('/')->assertRedirect('/login');
});

it('logs a deactivated user out on the next request', function () {
    $user = User::factory()->tutor()->create();
    $user->active = false;
    $user->save();

    $this->actingAs($user)->get('/')->assertRedirect('/login');
    $this->assertGuest();
});
