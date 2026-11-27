<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
| M1 / B8 · ADR-0017: the password recovery and the login do not reveal which e-mails exist.
*/

/** @return array{int, mixed, array<string, mixed>} status, flashed status, errors */
function resetResponse($test, string $email): array
{
    $response = $test->from('/forgot-password')->post('/forgot-password', ['email' => $email]);

    return [$response->getStatusCode(), session('status'), session('errors')?->getMessages() ?? []];
}

it('answers the same for a known, an unknown, an inactive and a throttled e-mail', function () {
    $known = User::factory()->tutor()->create();
    $inactive = User::factory()->tutor()->inactive()->create();

    $first = resetResponse($this, $known->email);
    $throttled = resetResponse($this, $known->email);        // broker: RESET_THROTTLED (60 s)
    $unknown = resetResponse($this, 'inor-ez@example.com');  // RESET_INVALID_USER
    $invited = resetResponse($this, $inactive->email);

    expect($first[0])->toBe(302)
        ->and($first[2])->toBe([])
        ->and($first[1])->not->toBeNull()
        ->and($throttled)->toBe($first)
        ->and($unknown)->toBe($first)
        ->and($invited)->toBe($first);
});

it('answers the same JSON for known and unknown e-mails', function () {
    $known = User::factory()->tutor()->create();

    $a = $this->postJson('/forgot-password', ['email' => $known->email]);
    $b = $this->postJson('/forgot-password', ['email' => $known->email]);
    $c = $this->postJson('/forgot-password', ['email' => 'inor-ez@example.com']);

    $a->assertOk();
    expect($b->getStatusCode())->toBe(200)->and($b->json())->toBe($a->json())
        ->and($c->getStatusCode())->toBe(200)->and($c->json())->toBe($a->json());
});

it('limits reset requests per IP whatever the e-mail (20/h)', function () {
    foreach (range(1, 20) as $i) {
        $this->post('/forgot-password', ['email' => "pertsona{$i}@example.com"])->assertSessionHasNoErrors();
    }

    $this->post('/forgot-password', ['email' => 'beste-bat@example.com'])->assertSessionHasErrors('email');
});

it('always checks a password hash, also for unknown or inactive users (B8)', function (string $who) {
    $email = match ($who) {
        'unknown' => 'inor-ez@example.com',
        'inactive' => User::factory()->tutor()->inactive()->create()->email,
    };
    Hash::shouldReceive('make')->zeroOrMoreTimes()->andReturn('$2y$04$dummy');
    Hash::shouldReceive('check')->once()->andReturnFalse();

    $this->post('/login', ['email' => $email, 'password' => 'edozein-pasahitz'])->assertSessionHasErrors('email');
    $this->assertGuest();
})->with(['unknown', 'inactive']);
