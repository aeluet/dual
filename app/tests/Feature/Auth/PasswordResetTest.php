<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('sends a reset link and limits it to 3 per hour (SEC-07)', function () {
    Notification::fake();
    $user = User::factory()->tutor()->create();

    $this->get('/forgot-password')->assertOk();

    foreach (range(1, 3) as $_) {
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
        $this->travel(61)->seconds(); // skip the broker's own 60 s throttle
    }

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasErrors('email');
    Notification::assertSentTo($user, ResetPassword::class);
});

it('enforces the password policy: min 12, no composition rules (SEC-06, C-13)', function () {
    $user = User::factory()->tutor()->create();
    $token = Password::createToken($user);

    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors('password');

    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'bost hitz luze xume', 'password_confirmation' => 'bost hitz luze xume'])
        ->assertSessionHasNoErrors();

    $this->post('/login', ['email' => $user->email, 'password' => 'bost hitz luze xume']);
    $this->assertAuthenticatedAs($user);
});

it('adds uncompromised() only when the DPO flag is on (C-13)', function () {
    config(['dual.security.password_uncompromised' => true]);
    $rule = Illuminate\Validation\Rules\Password::default();
    expect((fn () => $this->uncompromised)->call($rule))->toBeTrue();

    config(['dual.security.password_uncompromised' => false]);
    $rule = Illuminate\Validation\Rules\Password::default();
    expect((fn () => $this->uncompromised)->call($rule))->toBeFalse();
});
