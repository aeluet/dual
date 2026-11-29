<?php

namespace App\Domain\Digest\Actions;

use App\Domain\Digest\Models\WeeklyDigest;
use App\Domain\Digest\Notifications\WeeklyDigestNotification;
use App\Domain\Identity\Enums\Role;
use App\Models\User;
use App\Support\Formatting\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\App;

/**
 * E16 · RF-TAR-07: weekly digest for every active tutor who did not opt out (users.weekly_digest).
 *  - Nothing to tell → nothing is sent (and nothing is recorded, so a later run that week may send).
 *  - At most one per tutor and ISO week: the weekly_digests row is claimed with insertOrIgnore on
 *    the (user_id, week_start) unique key before notifying, so repeated or parallel runs never
 *    send twice.
 *  - Rendered in the recipient's language, like the task reminders (SendTaskReminders).
 * Run by `dual:weekly-digest` (routes/console.php, config('dual.digest')).
 */
final class SendWeeklyDigests
{
    public function __construct(private readonly BuildDigestCounts $build) {}

    /** @return int digests queued */
    public function __invoke(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $weekStart = $today->startOfWeek(CarbonImmutable::MONDAY);

        $tutors = User::query()
            ->role(Role::Tutor->value)
            ->where('active', true)
            ->where('weekly_digest', true)
            ->whereDoesntHave('weeklyDigests', fn ($q) => $q->whereDate('week_start', $weekStart->toDateString()))
            ->orderBy('id')
            ->get();

        $sent = 0;
        foreach ($tutors as $tutor) {
            $counts = ($this->build)($tutor, $today);
            if ($counts->isEmpty()) {
                continue;
            }

            $claimed = WeeklyDigest::query()->insertOrIgnore([
                'user_id' => $tutor->id,
                'week_start' => $weekStart->toDateString(),
                'counts' => json_encode($counts->toArray()),
                'sent_at' => CarbonImmutable::now(),
                'created_at' => CarbonImmutable::now(),
                'updated_at' => CarbonImmutable::now(),
            ]);
            if ($claimed !== 1) {
                continue;
            }

            $tutor->notify($this->notification($tutor, $counts->toArray(), $weekStart));
            $sent++;
        }

        return $sent;
    }

    /** @param  array<string, int>  $counts */
    private function notification(User $tutor, array $counts, CarbonImmutable $weekStart): WeeklyDigestNotification
    {
        $previous = App::getLocale();
        App::setLocale($tutor->locale ?: (string) config('app.locale'));

        try {
            return (new WeeklyDigestNotification($counts, Format::date($weekStart), route('tutor.tasks.index')))
                ->locale($tutor->locale ?: (string) config('app.locale'));
        } finally {
            App::setLocale($previous);
        }
    }
}
