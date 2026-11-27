<?php

use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

function issue(?User $invitee = null, ?User $sender = null): array
{
    $invitee ??= User::factory()->inactive()->tutor()->create();
    $sender ??= User::factory()->admin()->create();
    $issued = app(InviteUser::class)($invitee, $sender);

    return [$issued, $invitee, $sender];
}

beforeEach(fn () => Notification::fake());

it('stores only the token hash and emails a signed URL valid for 7 days (SEC-08)', function () {
    [$issued, $invitee] = issue();

    parse_str((string) parse_url($issued->url, PHP_URL_QUERY), $query);
    expect($issued->invitation->token_hash)->toBe(hash('sha256', $query['token']))
        ->and($issued->invitation->token_hash)->not->toBe($query['token'])
        ->and($query)->toHaveKeys(['expires', 'signature'])
        ->and($issued->invitation->expires_at->diffInDays(now(), true))->toBeGreaterThan(6.9);

    Notification::assertSentOnDemand(InvitationNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === $invitee->email);
});

it('revokes the previous invitation when resending (RF-AUT-05)', function () {
    [$first, $invitee, $sender] = issue();
    [$second] = issue($invitee, $sender);

    expect($first->invitation->fresh()->revoked_at)->not->toBeNull()
        ->and($second->invitation->fresh()->revoked_at)->toBeNull();

    $this->get($first->url)->assertStatus(410)->assertSee(__('identity.invitation.invalid.revoked'));
});

it('activates the account with a valid link, once', function () {
    [$issued, $invitee] = issue();

    $this->get($issued->url)->assertOk()->assertSee(__('legal.activation.title'));

    $this->post($issued->url, ['password' => 'pasahitz luze berria', 'password_confirmation' => 'pasahitz luze berria'])
        ->assertRedirect(route('login'));

    $invitee->refresh();
    expect($invitee->active)->toBeTrue()->and($invitee->email_verified_at)->not->toBeNull();

    $this->post('/login', ['email' => $invitee->email, 'password' => 'pasahitz luze berria']);
    $this->assertAuthenticatedAs($invitee);
    auth()->logout();

    // reused link
    $this->get($issued->url)->assertStatus(410)->assertSee(__('identity.invitation.invalid.used'));
    $this->post($issued->url, ['password' => 'beste pasahitz luze bat', 'password_confirmation' => 'beste pasahitz luze bat'])
        ->assertRedirect(route('login'))->assertSessionHas('error');
});

it('rejects a tampered signature', function () {
    [$issued] = issue();

    $this->get(str_replace('signature=', 'signature=00', $issued->url))->assertForbidden();
});

it('rejects a wrong token even with a valid signature of another invitation', function () {
    [$issued] = issue();
    $other = Invitation::factory()->create();
    $url = str_replace('/invitations/'.$issued->invitation->id, '/invitations/'.$other->id, $issued->url);

    $this->get($url)->assertForbidden(); // signature covers the id
});

it('rejects expired links', function () {
    [$issued] = issue();
    $this->travel(8)->days();

    $this->get($issued->url)->assertForbidden(); // signed URL expired
});

it('rejects links whose invitation expired before the URL (DB check)', function () {
    [$issued] = issue();
    $issued->invitation->forceFill(['expires_at' => now()->subMinute()])->save();

    $this->get($issued->url)->assertStatus(410)->assertSee(__('identity.invitation.invalid.expired'));
});

it('applies the password policy on activation', function () {
    [$issued] = issue();

    $this->post($issued->url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
});

it('limits invitations to 30 per hour per sender (SEC-07)', function () {
    $sender = User::factory()->admin()->create();
    $invitee = User::factory()->inactive()->create();

    foreach (range(1, 30) as $_) {
        app(InviteUser::class)($invitee, $sender);
    }

    app(InviteUser::class)($invitee, $sender);
})->throws(TooManyInvitations::class);

it('links the invitation to a placement for student access (E7 reuse)', function () {
    $placement = Placement::factory()->create();
    $student = User::factory()->inactive()->student()->create();
    $tutor = User::factory()->tutor()->create();

    $issued = app(InviteUser::class)($student, $tutor, $placement, 'student');

    expect($issued->invitation->placement_id)->toBe($placement->id);
});
