<?php

use App\Domain\Placements\Models\Placement;
use App\Domain\Retention\Notifications\PurgeUpcoming;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/*
| E15 · RF-RET-03: notice_days before the purge the admins get the list (counts per cycle/year in
| a queued, encrypted mail with no personal data; the names are behind the login) and the
| placements are marked as notified. Only while the purge is enabled.
*/

beforeEach(function () {
    Notification::fake();
    config(['dual.features.purge' => true]);
});

function purgeIn(int $days): Placement
{
    $placement = Placement::factory()->create();
    Placement::query()->whereKey($placement->id)->update(['purge_after' => now()->addDays($days)->toDateString()]);

    return $placement->refresh();
}

it('tells every active admin once, with counts only, and marks the placements', function () {
    $admin = User::factory()->admin()->create();
    $inactive = User::factory()->admin()->create();
    $inactive->forceFill(['active' => false])->save();
    $tutor = User::factory()->tutor()->create();

    $soon = purgeIn(20);
    $later = purgeIn(60);

    $this->artisan('dual:purge-notice')->expectsOutputToContain('Placements notified: 1')->assertSuccessful();

    Notification::assertSentTo($admin, PurgeUpcoming::class, function (PurgeUpcoming $n) use ($soon) {
        $mail = $n->toMail($soon);
        $text = implode(' ', array_merge($mail->introLines, $mail->outroLines));

        return $n->days === 30
            && $n->groups[0]['count'] === 1
            && $n->groups[0]['cycle'] === $soon->cycle->code
            && str_contains($n->url, '/admin/retention')
            && ! str_contains($text, $soon->student->last_name_1);
    });
    Notification::assertNotSentTo([$inactive, $tutor], PurgeUpcoming::class);
    expect($soon->refresh()->purge_notified_at)->not->toBeNull()
        ->and($later->refresh()->purge_notified_at)->toBeNull();

    // Already notified: no second mail.
    $this->artisan('dual:purge-notice')->expectsOutputToContain('Placements notified: 0')->assertSuccessful();
    Notification::assertSentToTimes($admin, PurgeUpcoming::class, 1);
});

it('sends nothing while the purge is disabled (pending DPO)', function () {
    config(['dual.features.purge' => false]);
    User::factory()->admin()->create();
    $soon = purgeIn(5);

    $this->artisan('dual:purge-notice')->expectsOutputToContain('disabled')->assertSuccessful();

    Notification::assertNothingSent();
    expect($soon->refresh()->purge_notified_at)->toBeNull();
});

it('is a queued, encrypted notification', function () {
    $n = new PurgeUpcoming([], 30, 'https://example.test');

    expect($n)->toBeInstanceOf(ShouldQueue::class)->toBeInstanceOf(ShouldBeEncrypted::class);
});

it('is scheduled daily, with the monthly dry-run and the real purge guarded by the flag', function () {
    $events = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command);

    expect($events->filter(fn ($c) => str_contains((string) $c, 'dual:purge-notice'))->count())->toBe(1)
        ->and($events->filter(fn ($c) => str_contains((string) $c, 'dual:purge --dry-run'))->count())->toBe(1)
        ->and($events->filter(fn ($c) => str_contains((string) $c, 'dual:prune-report-archives'))->count())->toBe(1)
        ->and($events->filter(fn ($c) => str_contains((string) $c, 'dual:backup-check'))->count())->toBe(1);
});
