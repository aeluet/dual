<?php

use App\Domain\Identity\Notifications\InvitationNotification;
use App\Livewire\Admin\Users\Index;
use App\Livewire\Admin\Users\StaffTable;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('lets the admin create a tutor and send the invitation (RF-AUT-01)', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Index::class)
        ->set('name', 'Jon Berria')
        ->set('email', 'jon@example.com')
        ->set('roles', ['tutor', 'admin'])
        ->call('prepare')
        ->assertDispatched('dialog-open', id: 'confirm-invite')
        ->call('invite')
        ->assertHasNoErrors()
        ->assertDispatched('announce');

    $user = User::query()->where('email', 'jon@example.com')->firstOrFail();
    expect($user->active)->toBeFalse()
        ->and($user->password)->toBeNull()
        ->and($user->getRoleNames()->sort()->values()->all())->toBe(['admin', 'tutor']);
    Notification::assertSentOnDemandTimes(InvitationNotification::class, 1);
});

it('validates the staff form', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Index::class)
        ->set('email', 'not-an-email')
        ->set('roles', ['student'])
        ->call('prepare')
        ->assertHasErrors(['name', 'email', 'roles.0']);
});

it('forbids staff management to tutors and students', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    Livewire::actingAs($user)->test(Index::class)->assertForbidden();
})->with(['tutor', 'student']);

it('ignores sorting by a non-whitelisted column (SEC-13)', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(StaffTable::class)
        ->call('sort', 'password')
        ->assertSet('sortBy', 'name')
        ->call('sort', 'email')
        ->assertSet('sortBy', 'email')
        ->assertSeeHtml('aria-sort="ascending"');
});

it('renders the staff page for admins', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee(__('identity.staff.title'));
});
