<?php

use App\Domain\Identity\Actions\ResolveStudentAccess;
use App\Domain\Identity\Actions\SendBulkStudentAccess;
use App\Domain\Identity\Actions\SendStudentAccess;
use App\Domain\Identity\Exceptions\StudentAccessNotAllowed;
use App\Domain\Identity\Exceptions\TooManyInvitations;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Domain\Identity\Support\StudentAccessEligibility;
use App\Domain\Placements\Enums\InvitationStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Livewire\StudentAccess\BulkSend;
use App\Livewire\StudentAccess\Button;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(fn () => Notification::fake());

function accessPlacement(?User $tutor = null, ?string $email = 'ane@example.com', array $placement = []): Placement
{
    $tutor ??= User::factory()->tutor()->create();

    return Placement::factory()->tutoredBy($tutor)
        ->for(Student::factory()->state(['email' => $email, 'first_name' => 'Ane']))
        ->create($placement);
}

/** @return array{0: Invitation, 1: string} invitation + plain URL from the last email */
function lastStudentLink(): array
{
    $url = null;
    Notification::assertSentOnDemand(InvitationNotification::class, function (InvitationNotification $n) use (&$url) {
        $url = $n->url;

        return $n->audience === 'student';
    });
    $invitation = Invitation::query()->latest('id')->firstOrFail();

    return [$invitation, (string) $url];
}

it('creates the inactive student account and sends a 7-day link (RF-AUT-02/04, A-1)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);

    app(SendStudentAccess::class)($placement, $tutor);

    $student = $placement->student->fresh();
    $user = User::query()->findOrFail($student->user_id);
    [$invitation, $url] = lastStudentLink();

    expect($user->active)->toBeFalse()
        ->and($user->password)->toBeNull()
        ->and($user->email)->toBe('ane@example.com')
        ->and($user->isStudent())->toBeTrue()
        ->and($invitation->placement_id)->toBe($placement->id)
        ->and($invitation->sent_by)->toBe($tutor->id)
        ->and($invitation->token_hash)->not->toContain(substr((string) parse_url($url, PHP_URL_QUERY), 0, 10))
        ->and((int) round($invitation->created_at->diffInDays($invitation->expires_at)))->toBe(7)
        ->and($placement->fresh()->invitation_status)->toBe(InvitationStatus::Sent)
        ->and(Task::query()->where('placement_id', $placement->id)->where('type', 'send_access')->firstOrFail()->status)->toBe(TaskStatus::Done);
});

it('explains why the access cannot be sent (RF-AUT-03)', function () {
    $noEmail = accessPlacement(email: null);
    $noTutor = Placement::factory()->for(Student::factory()->state(['email' => 'x@example.com']))->create();
    $noCompany = accessPlacement(placement: ['company_id' => null]);

    $eligibility = app(StudentAccessEligibility::class);

    expect($eligibility->reasons($noEmail))->toBe(['invitations.reasons.no_email'])
        ->and($eligibility->reasons($noTutor))->toBe(['placements.missing.tutor'])
        ->and($eligibility->reasons($noCompany))->toBe(['placements.missing.company']);

    app(SendStudentAccess::class)($noEmail, $noEmail->tutor()->firstOrFail());
})->throws(StudentAccessNotAllowed::class);

it('shows the button with its reasons to the tutor only (C-14)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor, email: null);

    Livewire::actingAs($tutor)->test(Button::class, ['placement' => $placement])
        ->assertSee(__('invitations.button.send'))
        ->assertSee(__('invitations.reasons.no_email'))
        ->assertSee(__('placements.invitation_statuses.none'))
        ->assertSeeHtml('disabled');

    $admin = User::factory()->admin()->create();
    Livewire::actingAs($admin)->test(Button::class, ['placement' => $placement])
        ->assertSee(__('placements.invitation_statuses.none'))
        ->assertDontSee(__('invitations.button.send'))
        ->call('send')
        ->assertForbidden();
});

it('sends from the button after confirming with the masked email (UX-04)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);

    Livewire::actingAs($tutor)->test(Button::class, ['placement' => $placement])
        ->assertSee('a•••@example.com')
        ->call('prepare')
        ->assertDispatched('dialog-open', id: 'send-access-'.$placement->id)
        ->call('send')
        ->assertDispatched('announce', message: __('invitations.button.sent'), level: 'success')
        ->assertSee(__('invitations.state.sent_on', ['date' => format_date(now())]))
        ->assertSee(__('invitations.button.resend'));
});

it('refuses other tutors and students on the button', function (string $role) {
    $placement = accessPlacement();
    $actor = $role === 'student'
        ? User::factory()->student()->create()
        : User::factory()->tutor()->create();

    Livewire::actingAs($actor)->test(Button::class, ['placement' => $placement])->assertForbidden();
})->with(['tutor', 'student']);

it('revokes the previous link when resending (RF-AUT-05)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);

    app(SendStudentAccess::class)($placement, $tutor);
    [$first, $firstUrl] = lastStudentLink();
    app(SendStudentAccess::class)($placement->fresh(), $tutor);

    expect($first->fresh()->revoked_at)->not->toBeNull()
        ->and(User::query()->where('email', 'ane@example.com')->count())->toBe(1)
        ->and(app(ResolveStudentAccess::class)($placement->fresh())->status)->toBe(InvitationStatus::Sent);

    $this->get($firstUrl)->assertStatus(410)->assertSee(__('identity.invitation.invalid.revoked'));
});

it('invalidates the link when the email changes before activation (RF-AUT-06)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);
    app(SendStudentAccess::class)($placement, $tutor);
    [$invitation, $url] = lastStudentLink();

    $student = $placement->student->fresh();
    $student->update(['email' => 'ane.berria@example.com']);

    expect($invitation->fresh()->revoked_at)->not->toBeNull()
        ->and(User::query()->findOrFail($student->user_id)->email)->toBe('ane.berria@example.com')
        ->and($placement->fresh()->invitation_status)->toBe(InvitationStatus::None);

    $this->get($url)->assertStatus(410);
});

it('marks links older than 7 days as expired (dual:expire-invitations)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);
    app(SendStudentAccess::class)($placement, $tutor);
    [, $url] = lastStudentLink();

    $this->travel(6)->days();
    $this->artisan('dual:expire-invitations')->assertSuccessful();
    expect($placement->fresh()->invitation_status)->toBe(InvitationStatus::Sent);

    $this->travel(2)->days();
    expect(app(ResolveStudentAccess::class)($placement->fresh())->status)->toBe(InvitationStatus::Expired);
    $this->artisan('dual:expire-invitations')->expectsOutputToContain('1')->assertSuccessful();

    expect($placement->fresh()->invitation_status)->toBe(InvitationStatus::Expired);
    $this->get($url)->assertForbidden(); // the signed URL itself has expired too
});

it('activates the student account once, with the notice adapted to minors (SEC-27, C-9)', function () {
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);
    app(SendStudentAccess::class)($placement, $tutor);
    [, $url] = lastStudentLink();

    $page = $this->get($url)->assertOk()
        ->assertSee(__('invitations.privacy.title'))
        ->assertSee(__('invitations.privacy.items.minors'))
        ->assertSee('type="password"', false)
        ->assertSee('autocomplete="new-password"', false);
    // SC 3.3.8: pasting and password managers allowed (no paste blocking, no autocomplete=off on passwords)
    expect($page->getContent())->not->toContain('onpaste')
        ->and(preg_match('/<input[^>]*type="password"[^>]*autocomplete="off"/', (string) $page->getContent()))->toBe(0);

    $this->post($url, ['password' => 'ikaslearen pasahitz luzea', 'password_confirmation' => 'ikaslearen pasahitz luzea'])
        ->assertRedirect(route('login'));

    expect($placement->fresh()->invitation_status)->toBe(InvitationStatus::Active);

    // reused
    $this->get($url)->assertStatus(410)->assertSee(__('identity.invitation.invalid.used'));
    // tampered
    $this->get(str_replace('signature=', 'signature=ff', $url))->assertForbidden();

    // the button no longer offers to send
    Livewire::actingAs($tutor)->test(Button::class, ['placement' => $placement])
        ->assertSee(__('placements.invitation_statuses.active'))
        ->assertDontSee(__('invitations.button.resend'));
    expect(fn () => app(SendStudentAccess::class)($placement->fresh(), $tutor))->toThrow(StudentAccessNotAllowed::class);
});

it('refuses an email that already belongs to another account', function () {
    User::factory()->tutor()->create(['email' => 'ane@example.com']);
    $tutor = User::factory()->tutor()->create();
    $placement = accessPlacement($tutor);

    try {
        app(SendStudentAccess::class)($placement, $tutor);
        $this->fail('expected StudentAccessNotAllowed');
    } catch (StudentAccessNotAllowed $e) {
        expect($e->reasons)->toBe(['invitations.reasons.email_taken']);
    }

    expect($placement->student->fresh()->user_id)->toBeNull();
    Notification::assertNothingSent();
});

it('limits a tutor to 30 sends per hour (SEC-07)', function () {
    $tutor = User::factory()->tutor()->create();
    $placements = collect(range(1, 31))->map(fn (int $i) => accessPlacement($tutor, "ikaslea{$i}@example.com"));

    foreach ($placements->take(30) as $placement) {
        app(SendStudentAccess::class)($placement, $tutor);
    }

    Livewire::actingAs($tutor)->test(Button::class, ['placement' => $placements->last()])
        ->call('send')
        ->assertDispatched('announce', message: __('invitations.too_many'), level: 'error');

    expect($placements->last()->student->fresh()->user_id)->toBeNull();
    expect(fn () => app(SendStudentAccess::class)($placements->last(), $tutor))->toThrow(TooManyInvitations::class);
});

it('sends to all my students with a complete placement and no account (RF-AUT-07)', function () {
    $tutor = User::factory()->tutor()->create();
    $a = accessPlacement($tutor, 'a@example.com');
    $b = accessPlacement($tutor, 'b@example.com');
    accessPlacement($tutor, null);                           // no email
    $pending = accessPlacement($tutor, 'p@example.com');
    app(SendStudentAccess::class)($pending, $tutor);         // pending link: not re-sent
    accessPlacement(User::factory()->tutor()->create(), 'other@example.com'); // not mine
    Notification::fake();

    expect(app(SendBulkStudentAccess::class)->recipients($tutor)->pluck('placements.id')->sort()->values()->all())->toBe([$a->id, $b->id]);

    Livewire::actingAs($tutor)->test(BulkSend::class)
        ->assertSee(trans_choice('invitations.bulk.count', 2, ['count' => 2]))
        ->call('prepare')
        ->assertDispatched('dialog-open', id: 'bulk-access')
        ->call('send')
        ->assertDispatched('announce', message: __('invitations.bulk.result', ['sent' => 2]), level: 'success');

    Notification::assertSentOnDemandTimes(InvitationNotification::class, 2);
    expect($a->fresh()->invitation_status)->toBe(InvitationStatus::Sent);
});
