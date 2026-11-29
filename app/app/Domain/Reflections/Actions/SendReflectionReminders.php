<?php

namespace App\Domain\Reflections\Actions;

use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Notifications\ReflectionReminderNotification;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Models\User;
use App\Support\Formatting\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

/**
 * RF-REF-04: on day 25 (`dual:reflection-reminders`, routes/console.php) every student whose
 * placement covers the current month and who has not submitted that month's reflection gets one
 * email. Withdrawn/closed placements and students without an active account are skipped.
 * At most one reminder per placement and month, even if the command runs twice (cache claim).
 */
final class SendReflectionReminders
{
    /** @return int reminders queued */
    public function __invoke(?CarbonImmutable $today = null): int
    {
        if (! config('dual.features.reflections')) {
            return 0;
        }

        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $month = ReflectionMonths::of($today);
        $start = ReflectionMonths::start($month);
        $deadline = ReflectionMonths::deadline($month);

        $placements = Placement::query()
            ->whereNotIn('placements.status', [PlacementStatus::Withdrawn->value, PlacementStatus::Closed->value])
            ->whereDate('placements.starts_on', '<=', $deadline->toDateString())
            ->whereDate('placements.ends_on', '>=', $start->toDateString())
            ->whereHas('student.user', fn ($q) => $q->where('active', true))
            ->whereNotIn('placements.id', StudentReflection::query()
                ->select('placement_id')
                ->where('month', $month)
                ->whereNotNull('submitted_at'))
            ->with('student.user')
            ->orderBy('placements.id')
            ->get();

        $sent = 0;
        foreach ($placements as $placement) {
            /** @var User|null $user */
            $user = $placement->student->user;
            if ($user === null || ! $user->isStudent()) {
                continue;
            }
            if (! Cache::add('reflection-reminder:'.$placement->id.':'.$month, true, $deadline->addDays(40))) {
                continue;
            }

            $user->notify($this->build($placement, $user, $month));
            $sent++;
        }

        return $sent;
    }

    private function build(Placement $placement, User $user, string $month): ReflectionReminderNotification
    {
        // Rendered in the student's language (UX-11/13).
        $previous = App::getLocale();
        App::setLocale($user->locale ?: (string) config('app.locale'));

        try {
            return (new ReflectionReminderNotification(
                $placement->id,
                $placement->student->first_name,
                ReflectionMonths::label($month),
                Format::date(ReflectionMonths::deadline($month)),
                route('student.reflections.edit', ['placement' => $placement->id, 'month' => $month]),
            ))->locale($user->locale);
        } finally {
            App::setLocale($previous);
        }
    }
}
