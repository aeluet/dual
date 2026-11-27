<?php

use App\Models\User;

it('forces admins without 2FA to the set-up page (SEC-09)', function () {
    $admin = User::factory()->admin()->withoutTwoFactor()->create();

    $this->actingAs($admin)->get('/')->assertRedirect(route('two-factor.setup'));
    $this->actingAs($admin)->get('/admin/users')->assertRedirect(route('two-factor.setup'));
    $this->actingAs($admin)->get(route('two-factor.setup'))->assertOk();
});

it('lets admins with confirmed 2FA in', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/')->assertOk();
});

it('does not require 2FA for tutors', function () {
    $tutor = User::factory()->tutor()->create();

    $this->actingAs($tutor)->get('/')->assertOk();
});

it('sends admins with 2FA to the TOTP challenge at login', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password-de-prueba'])
        ->assertRedirect('/two-factor-challenge');
    $this->assertGuest();
    $this->get('/two-factor-challenge')->assertOk();
});

it('ignores the "2FA off" flag outside the local environment', function () {
    config(['dual.security.admin_two_factor_required' => false]);
    $admin = User::factory()->admin()->withoutTwoFactor()->create();

    // APP_ENV=testing is not local → still required
    $this->actingAs($admin)->get('/')->assertRedirect(route('two-factor.setup'));
});

it('honours the "2FA off" flag in local', function () {
    config(['dual.security.admin_two_factor_required' => false]);
    app()->detectEnvironment(fn () => 'local');
    $admin = User::factory()->admin()->withoutTwoFactor()->create();

    $this->actingAs($admin)->get('/')->assertOk();
});
