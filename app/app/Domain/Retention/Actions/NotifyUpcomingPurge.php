<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Models\Placement;
use App\Domain\Retention\Notifications\PurgeUpcoming;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

/**
 * RF-RET-03 (ADR-0021): tells every active admin, notice_days before, which placements will be
 * purged (counts per cycle/year in the mail, the full list on the admin screen) and marks them
 * notified. The real purge waits notice_days after this mark. Returns the placements notified.
 */
final class NotifyUpcomingPurge
{
    public function __construct(private readonly PurgeCandidates $candidates) {}

    public function __invoke(CarbonImmutable $today): int
    {
        $this->candidates->fillMissingDates();
        $placements = $this->candidates->toNotify($today)->with(['cycle', 'academicYear'])->orderBy('purge_after')->get();
        if ($placements->isEmpty()) {
            return 0;
        }

        $admins = User::role(Role::Admin->value)->where('active', true)->get();
        if ($admins->isEmpty()) {
            SecurityLog::event('purge_notice_without_admins', ['placements' => $placements->count()]);

            return 0;
        }

        $groups = $placements
            ->groupBy(fn (Placement $p): string => $p->academic_year_id.'-'.$p->cycle_id)
            ->map(fn ($group): array => [
                'cycle' => (string) $group->first()->cycle->code,
                'year' => (string) $group->first()->academicYear->code,
                'count' => $group->count(),
                'first_date' => (string) $group->min(fn (Placement $p): string => (string) $p->purge_after?->toDateString()),
            ])
            ->sortBy(fn (array $g): string => $g['year'].$g['cycle'])
            ->values()->all();

        Notification::send($admins, new PurgeUpcoming($groups, PurgeCandidates::noticeDays(), route('admin.retention.index')));
        Placement::query()->whereKey($placements->modelKeys())->update(['purge_notified_at' => now()]);

        SecurityLog::event('purge_notice_sent', ['placements' => $placements->count(), 'admins' => $admins->count()]);

        return $placements->count();
    }
}
