<?php

use App\Models\User;
use App\Support\Formatting\Format;
use Carbon\CarbonImmutable;

it('defaults to Basque', function () {
    $this->get('/login')->assertSee('lang="eu"', false)->assertSee('Hasi saioa');
});

it('uses the browser language when supported', function () {
    $this->withHeader('Accept-Language', 'es-ES,es;q=0.9')->get('/login')->assertSee('lang="es"', false)->assertSee('Iniciar sesión');
});

it('persists the choice in session and on the user (UX-11)', function () {
    $user = User::factory()->tutor()->create(['locale' => 'eu']);

    $this->actingAs($user)->from('/')->post('/locale', ['locale' => 'es'])->assertRedirect('/');

    expect($user->fresh()->locale)->toBe('es');
    $this->actingAs($user->fresh())->get('/')->assertSee('lang="es"', false);
});

it('rejects unsupported locales', function () {
    $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
});

it('formats dates and decimals per locale (UX-13)', function () {
    $date = CarbonImmutable::parse('2026-11-27');

    app()->setLocale('eu');
    expect(Format::date($date))->toBe('2026/11/27')->and(Format::decimal(7.8))->toBe('7,8')->and(Format::tenths(78))->toBe('7,8');

    app()->setLocale('es');
    expect(Format::date($date))->toBe('27/11/2026')->and(format_decimal(1234.5, 2))->toBe('1.234,50');
});
