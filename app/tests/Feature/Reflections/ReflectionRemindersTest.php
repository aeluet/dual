<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Notifications\ReflectionReminderNotification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/*
| RF-REF-04 · SEC-20/22: day 25, one email to each student whose reflection of the month is not
| submitted. Placement 2026-01-01 → 2026-05-31.
*/

function reminderStudent(array $placement = [], array $user = []): array
{
    $student = User::factory()->student()->create($user);
    $p = Placement::factory()->tutoredBy(User::factory()->tutor()->create())
        ->for(Student::factory()->state(['user_id' => $student->id, 'first_name' => 'Ane', 'last_name_1' => 'Ikaslea', 'dni' => fake()->unique()->numerify('########').'Z']))
        ->create($placement + ['starts_on' => '2026-01-01', 'ends_on' => '2026-05-31']);

    return [$student, $p];
}

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-03-01 08:00')); // placements are created in progress
});

it('runs on day 25 of every month (travelTo)', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'dual:reflection-reminders'));
    expect($event)->not->toBeNull();

    $this->travelTo(CarbonImmutable::parse('2026-03-25 08:00'));
    expect($event->isDue(app()))->toBeTrue();
    $this->travelTo(CarbonImmutable::parse('2026-03-24 08:00'));
    expect($event->isDue(app()))->toBeFalse();
    $this->travelTo(CarbonImmutable::parse('2026-03-26 08:00'));
    expect($event->isDue(app()))->toBeFalse();
});

it('reminds only the students who have not submitted, once a month (RF-REF-04)', function () {
    [$pending] = reminderStudent();
    [$withDraft, $draftPlacement] = reminderStudent();
    [$done, $donePlacement] = reminderStudent();
    [$inactive] = reminderStudent(user: ['active' => false]);
    [$later] = reminderStudent(['starts_on' => '2026-04-01']);

    StudentReflection::factory()->create(['placement_id' => $draftPlacement->id, 'month' => '2026-03']);
    StudentReflection::factory()->submitted(CarbonImmutable::parse('2026-03-20'))->create(['placement_id' => $donePlacement->id, 'month' => '2026-03']);
    // last month's submission does not count for this month
    StudentReflection::factory()->submitted(CarbonImmutable::parse('2026-02-20'))->create(['placement_id' => $draftPlacement->id, 'month' => '2026-02']);

    $this->travelTo(CarbonImmutable::parse('2026-03-25 08:00'));
    $this->artisan('dual:reflection-reminders')->expectsOutput('Reflection reminders queued: 2')->assertSuccessful();
    $this->artisan('dual:reflection-reminders')->assertSuccessful(); // second run: nothing new

    Notification::assertSentToTimes($pending, ReflectionReminderNotification::class, 1);
    Notification::assertSentToTimes($withDraft, ReflectionReminderNotification::class, 1);
    Notification::assertNotSentTo($done, ReflectionReminderNotification::class);
    Notification::assertNotSentTo($inactive, ReflectionReminderNotification::class);
    Notification::assertNotSentTo($later, ReflectionReminderNotification::class);

    // Next month, a new reminder.
    $this->travelTo(CarbonImmutable::parse('2026-04-25 08:00'));
    $this->artisan('dual:reflection-reminders')->assertSuccessful();
    Notification::assertSentToTimes($pending, ReflectionReminderNotification::class, 2);
    Notification::assertSentToTimes($later, ReflectionReminderNotification::class, 1);
});

it('skips withdrawn placements and months outside the placement', function () {
    [$withdrawn, $p] = reminderStudent();
    $p->forceFill(['withdrawn_on' => '2026-02-10', 'withdrawal_reason' => 'x'])->save();
    [$outside] = reminderStudent();

    $this->travelTo(CarbonImmutable::parse('2026-07-25 08:00'));
    $this->artisan('dual:reflection-reminders')->assertSuccessful();
    Notification::assertNotSentTo($outside, ReflectionReminderNotification::class);

    $this->travelTo(CarbonImmutable::parse('2026-03-25 08:00'));
    $this->artisan('dual:reflection-reminders')->assertSuccessful();
    expect($p->refresh()->status->value)->toBe('baja');
    Notification::assertNotSentTo($withdrawn, ReflectionReminderNotification::class);
});

it('sends a queued, encrypted email with minimal data and never the reflection text (SEC-20/22)', function () {
    [$student, $placement] = reminderStudent(user: ['locale' => 'es']);
    StudentReflection::factory()->create([
        'placement_id' => $placement->id, 'month' => '2026-03',
        'answers' => ['done' => 'ZIRRIBORRO-SEKRETUA', 'learned' => null, 'difficulties' => null],
    ]);

    $this->travelTo(CarbonImmutable::parse('2026-03-25 08:00'));
    $this->artisan('dual:reflection-reminders')->assertSuccessful();

    Notification::assertSentTo($student, ReflectionReminderNotification::class, function (ReflectionReminderNotification $n) use ($student, $placement) {
        expect($n)->toBeInstanceOf(ShouldQueue::class)->toBeInstanceOf(ShouldBeEncrypted::class);
        app()->setLocale('es');
        $mail = $n->toMail($student);
        $text = implode(' ', [$mail->subject, $mail->greeting, ...$mail->introLines, ...$mail->outroLines, $mail->actionUrl]);

        expect($mail->subject)->toContain('marzo de 2026')
            ->and($mail->greeting)->toContain('Ane')
            ->and($mail->actionUrl)->toBe(route('student.reflections.edit', ['placement' => $placement->id, 'month' => '2026-03']))
            ->and($text)->not->toContain('ZIRRIBORRO-SEKRETUA')
            ->not->toContain('Ikaslea')
            ->not->toContain($placement->student->dni);

        return true;
    });
});

it('sends nothing when the reflections phase is off', function () {
    config(['dual.features.reflections' => false]);
    reminderStudent();

    $this->travelTo(CarbonImmutable::parse('2026-03-25 08:00'));
    $this->artisan('dual:reflection-reminders')->assertSuccessful();
    Notification::assertNothingSent();
});
