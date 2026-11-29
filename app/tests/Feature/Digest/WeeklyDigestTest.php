<?php

use App\Domain\Digest\Actions\BuildDigestCounts;
use App\Domain\Digest\Models\WeeklyDigest;
use App\Domain\Digest\Notifications\WeeklyDigestNotification;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Digest\Preferences;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| E16 · RF-TAR-07: weekly digest. Monday 2026-03-02 is the reference run date.
*/
const DIGEST_MONDAY = '2026-03-02 07:30';

/** A placement whose tasks are created by hand (no tutor → no generated tasks). */
function digestTask(User $tutor, TaskType $type, string $dueOn, array $placement = [], array $task = []): Task
{
    $p = Placement::factory()
        ->for(Student::factory()->state(['first_name' => 'Ane', 'last_name_1' => 'Ikaslea']))
        ->create($placement);

    return Task::factory()->create(['placement_id' => $p->id, 'type' => $type, 'due_on' => $dueOn, 'assignee_id' => $tutor->id] + $task);
}

it('counts overdue and this-week tasks, follow-ups and evaluations, by type', function () {
    $tutor = User::factory()->tutor()->create();
    digestTask($tutor, TaskType::Instructor, '2026-02-20');    // overdue
    digestTask($tutor, TaskType::Plan, '2026-03-08');          // Sunday: this week
    digestTask($tutor, TaskType::Documents, '2026-03-09');     // next week: not counted
    digestTask($tutor, TaskType::FollowUp, '2026-02-27');      // follow-up overdue
    digestTask($tutor, TaskType::FollowUp, '2026-03-16');      // follow-up within 14 days
    digestTask($tutor, TaskType::FollowUp, '2026-03-17');      // beyond 14 days
    digestTask($tutor, TaskType::Evaluation, '2026-03-10');    // evaluation due soon
    digestTask($tutor, TaskType::Evaluation, '2026-05-10');    // far away
    digestTask($tutor, TaskType::Plan, '2026-02-20', task: [])->forceFill(['status' => TaskStatus::Done])->save();
    digestTask($tutor, TaskType::Plan, '2026-02-20', ['status' => PlacementStatus::Withdrawn]);
    digestTask(User::factory()->tutor()->create(), TaskType::Plan, '2026-02-20'); // someone else's

    $counts = app(BuildDigestCounts::class)($tutor, CarbonImmutable::parse(DIGEST_MONDAY));

    expect($counts->toArray())->toBe([
        'tasks_overdue' => 1,
        'tasks_this_week' => 1,
        'follow_ups_overdue' => 1,
        'follow_ups_upcoming' => 1,
        'evaluations_pending' => 1,
    ]);
});

it('emails each tutor once per week, only when there is something (idempotent)', function () {
    Notification::fake();
    $busy = User::factory()->tutor()->create();
    $idle = User::factory()->tutor()->create();
    digestTask($busy, TaskType::Instructor, '2026-03-04');

    $this->travelTo(CarbonImmutable::parse(DIGEST_MONDAY));
    $this->artisan('dual:weekly-digest')->expectsOutputToContain('1')->assertSuccessful();
    $this->artisan('dual:weekly-digest')->assertSuccessful();
    $this->travelTo(CarbonImmutable::parse('2026-03-05 07:30'));
    $this->artisan('dual:weekly-digest')->assertSuccessful();

    Notification::assertSentToTimes($busy, WeeklyDigestNotification::class, 1);
    Notification::assertNotSentTo($idle, WeeklyDigestNotification::class);
    expect(WeeklyDigest::query()->where('user_id', $busy->id)->count())->toBe(1)
        ->and(WeeklyDigest::query()->where('user_id', $idle->id)->exists())->toBeFalse();

    // next week: a new digest
    $this->travelTo(CarbonImmutable::parse('2026-03-09 07:30'));
    $this->artisan('dual:weekly-digest')->assertSuccessful();
    Notification::assertSentToTimes($busy, WeeklyDigestNotification::class, 2);
});

it('respects the opt-out and skips inactive users and non-tutors', function () {
    Notification::fake();
    $optedOut = User::factory()->tutor()->create();
    $optedOut->forceFill(['weekly_digest' => false])->save();
    $inactive = User::factory()->tutor()->inactive()->create();
    $admin = User::factory()->admin()->create();
    foreach ([$optedOut, $inactive, $admin] as $user) {
        digestTask($user, TaskType::Instructor, '2026-02-20');
    }

    $this->travelTo(CarbonImmutable::parse(DIGEST_MONDAY));
    $this->artisan('dual:weekly-digest')->assertSuccessful();

    Notification::assertNothingSent();
});

it('sends only counts and a link, queued, encrypted and in the tutor language (SEC-20, SEC-22)', function () {
    Notification::fake();
    $tutor = User::factory()->tutor()->create(['locale' => 'es']);
    digestTask($tutor, TaskType::Instructor, '2026-02-20');
    digestTask($tutor, TaskType::FollowUp, '2026-03-10');

    $this->travelTo(CarbonImmutable::parse(DIGEST_MONDAY));
    $this->artisan('dual:weekly-digest');

    Notification::assertSentTo($tutor, WeeklyDigestNotification::class, function (WeeklyDigestNotification $n) use ($tutor) {
        app()->setLocale('es');
        $mail = $n->toMail($tutor);
        $text = $mail->subject.' '.implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);

        return $n instanceof ShouldQueue && $n instanceof ShouldBeEncrypted
            && $n->locale === 'es'
            && str_contains($text, 'Tareas vencidas: 1')
            && str_contains($text, 'Seguimientos de los próximos 14 días: 1')
            && ! str_contains($text, 'Tareas que vencen esta semana')
            && str_contains($text, '02/03/2026')
            && ! str_contains($text, 'Ane')
            && ! str_contains($text, '12345678Z')
            && $mail->actionUrl === route('tutor.tasks.index');
    });
});

it('is scheduled weekly on Monday at 07:30 Europe/Madrid by default', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'dual:weekly-digest'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('30 7 * * 1')
        ->and($event->timezone)->toBe('Europe/Madrid');
});

it('lets the tutor opt out from the preferences screen', function () {
    $tutor = User::factory()->tutor()->create();
    $this->actingAs($tutor)->get(route('tutor.digest.preferences'))->assertOk()->assertSee(__('digest.preferences.weekly_digest'));

    Livewire::actingAs($tutor)->test(Preferences::class)
        ->assertSet('weeklyDigest', true)
        ->set('weeklyDigest', false)
        ->call('save')
        ->assertDispatched('announce');

    expect($tutor->fresh()->weekly_digest)->toBeFalse();
});

it('applies the role matrix to the preferences screen', function (string $role, int $status) {
    $user = match ($role) {
        'admin' => User::factory()->admin()->create(),
        'tutor' => User::factory()->tutor()->create(),
        'student' => User::factory()->student()->create(),
    };

    $this->actingAs($user)->get(route('tutor.digest.preferences'))->assertStatus($status);
})->with([
    ['tutor', 200],
    ['admin', 403],
    ['student', 403],
]);

it('never lets a user change somebody else\'s preferences', function () {
    $tutor = User::factory()->tutor()->create();
    $other = User::factory()->tutor()->create();

    expect($tutor->can('updatePreferences', $tutor))->toBeTrue()
        ->and($tutor->can('updatePreferences', $other))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('updatePreferences', $other))->toBeFalse();
});
