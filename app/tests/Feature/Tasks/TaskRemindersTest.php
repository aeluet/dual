<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Placements\Models\Student;
use App\Domain\Tasks\Actions\RescheduleTask;
use App\Domain\Tasks\Models\Task;
use App\Domain\Tasks\Notifications\TaskReminderNotification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/*
| Placement 2026-01-01 → 2026-05-01: the "instructor" task is due 2026-01-08 and is the only task
| due between 2026-01-04 and 2026-01-29 (send_access/documents are due 2025-12-25).
*/
function reminderPlacement(?User $tutor = null): Placement
{
    return Placement::factory()
        ->tutoredBy($tutor ?? User::factory()->tutor()->create())
        ->for(Student::factory()->state(['first_name' => 'Ane', 'last_name_1' => 'Ikaslea', 'dni' => '12345678Z']))
        ->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-05-01']);
}

it('emails the reminder exactly 2 days before, and only once (RF-TAR-06)', function () {
    Notification::fake();
    $tutor = User::factory()->tutor()->create();
    reminderPlacement($tutor);

    $this->travelTo(CarbonImmutable::parse('2026-01-05 07:00'));
    $this->artisan('dual:task-reminders')->assertSuccessful();
    Notification::assertNothingSent();

    $this->travelTo(CarbonImmutable::parse('2026-01-06 07:00'));
    $this->artisan('dual:task-reminders')->expectsOutputToContain('1')->assertSuccessful();
    Notification::assertSentToTimes($tutor, TaskReminderNotification::class, 1);

    // same morning again, and the next days: no second email
    $this->artisan('dual:task-reminders')->assertSuccessful();
    $this->travelTo(CarbonImmutable::parse('2026-01-07 07:00'));
    $this->artisan('dual:task-reminders')->assertSuccessful();
    $this->travelTo(CarbonImmutable::parse('2026-01-08 07:00'));
    $this->artisan('dual:task-reminders')->assertSuccessful();

    Notification::assertSentToTimes($tutor, TaskReminderNotification::class, 1);
    expect(Task::query()->where('type', 'instructor')->value('reminder_sent_at'))->not->toBeNull();
});

it('does not remind tasks that are already done', function () {
    Notification::fake();
    $placement = reminderPlacement();
    PlacementInstructor::factory()->create(['placement_id' => $placement->id]);

    $this->travelTo(CarbonImmutable::parse('2026-01-06 07:00'));
    $this->artisan('dual:task-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});

it('sends the minimum personal data, queued and encrypted (SEC-20, SEC-22)', function () {
    Notification::fake();
    $tutor = User::factory()->tutor()->create(['locale' => 'es']);
    reminderPlacement($tutor);

    $this->travelTo(CarbonImmutable::parse('2026-01-06 07:00'));
    $this->artisan('dual:task-reminders');

    Notification::assertSentTo($tutor, TaskReminderNotification::class, function (TaskReminderNotification $n) use ($tutor) {
        $mail = $n->toMail($tutor);
        $text = $mail->subject.' '.implode(' ', $mail->introLines).' '.implode(' ', $mail->outroLines);

        return $n instanceof ShouldQueue && $n instanceof ShouldBeEncrypted
            && $n->locale === 'es'
            && str_contains($text, 'Ane Ikaslea')
            && str_contains($text, '08/01/2026')
            && ! str_contains($text, '12345678Z')
            && $mail->actionUrl === route('tutor.tasks.index');
    });
});

it('really delivers one email through the queue and the mailer', function () {
    config(['mail.default' => 'array', 'queue.default' => 'sync']);
    $tutor = User::factory()->tutor()->create();
    reminderPlacement($tutor);

    $this->travelTo(CarbonImmutable::parse('2026-01-06 07:00'));
    $this->artisan('dual:task-reminders');
    $this->artisan('dual:task-reminders');

    $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1)
        ->and($messages->first()->getEnvelope()->getRecipients()[0]->getAddress())->toBe($tutor->email);
});

it('catches up a reminder for a task moved inside the window', function () {
    Notification::fake();
    $tutor = User::factory()->tutor()->create();
    $placement = reminderPlacement($tutor);
    $followUp = Task::query()->where('placement_id', $placement->id)->where('type', 'follow_up')->where('sequence', 1)->firstOrFail();

    $this->travelTo(CarbonImmutable::parse('2026-01-20 07:00'));
    app(RescheduleTask::class)($followUp, CarbonImmutable::parse('2026-01-21'), $tutor);
    $this->artisan('dual:task-reminders');

    Notification::assertSentToTimes($tutor, TaskReminderNotification::class, 1);
});

it('is scheduled daily at 07:00', function () {
    $events = collect(app(Schedule::class)->events());

    $reminders = $events->first(fn ($e) => str_contains((string) $e->command, 'dual:task-reminders'));
    $expire = $events->first(fn ($e) => str_contains((string) $e->command, 'dual:expire-invitations'));

    expect($reminders?->expression)->toBe('0 7 * * *')
        ->and($expire)->not->toBeNull();
});
