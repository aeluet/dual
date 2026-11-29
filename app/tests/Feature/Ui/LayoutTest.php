<?php

use App\Models\User;
use App\Support\Navigation\NavigationRegistry;

it('renders the layout landmarks, live region and legal link', function () {
    $tutor = User::factory()->tutor()->create();

    $this->actingAs($tutor)->get('/')
        ->assertOk()
        ->assertSee('id="main"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee(route('legal'), false)
        ->assertSee('data-menu-toggle', false)
        ->assertSee('name="session-lifetime"', false);
});

it('builds the menu by role from config/navigation (UX-02)', function () {
    $admin = User::factory()->admin()->create();
    $tutor = User::factory()->tutor()->create();

    $this->actingAs($admin)->get('/')->assertSee(route('admin.users.index'), false);
    $this->actingAs($tutor)->get('/')->assertDontSee(route('admin.users.index'), false);
});

it('hides menu entries whose feature flag is off', function () {
    config(['dual.features.planning' => false]);
    config(['navigation.test' => [['key' => 'plan', 'route' => 'home', 'label' => 'nav.home', 'roles' => ['tutor'], 'feature' => 'planning']]]);
    $tutor = User::factory()->tutor()->create();

    $items = app(NavigationRegistry::class)->for($tutor);
    expect(collect($items)->pluck('key')->all())->not->toContain('plan');

    config(['dual.features.planning' => true]);
    $items = app(NavigationRegistry::class)->for($tutor);
    expect(collect($items)->pluck('key')->all())->toContain('plan');
});

it('serves the legal notice without login (SEC-27)', function () {
    $this->get('/legal')->assertOk()->assertSee(__('legal.title'));
});

it('extends the session with the keepalive endpoint (UX-03)', function () {
    $this->actingAs(User::factory()->tutor()->create())->post('/session/keepalive')->assertNoContent();
});

it('does not expose dev pages outside local', function () {
    $this->get('/dev/styleguide')->assertNotFound();
});

it('shows a single catalog entry to an admin who is also a tutor', function () {
    $user = User::factory()->admin()->create();
    $user->assignRole('tutor');

    $keys = array_column(app(NavigationRegistry::class)->for($user), 'key');

    expect($keys)->toContain('catalog')->not->toContain('catalog-tutor');
});
