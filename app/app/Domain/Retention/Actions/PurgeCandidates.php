<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Placements\Actions\ComputePurgeAfter;
use App\Domain\Placements\Models\Placement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which placements the retention touches (RF-RET-01/03, ADR-0021), by placements.purge_after:
 *
 *  - upcoming($today): purge_after <= today + notice_days → the admin's list (30 days before);
 *  - toNotify($today): upcoming ones the admin has not been told about yet;
 *  - due($today): purge_after <= today;
 *  - eligible($today) (= __invoke): due AND told at least notice_days ago. The real purge never
 *    deletes a placement whose list the admin has not had for 30 days (RF-RET-03, C-6);
 *  - awaitingNotice($today): due but not eligible yet.
 *
 * fillMissingDates() first computes purge_after where it is still NULL (e.g. placements saved
 * before their academic year had an end date), with the same rule as the observer.
 */
final class PurgeCandidates
{
    public function __construct(private readonly ComputePurgeAfter $computePurgeAfter) {}

    /** @return Builder<Placement> */
    public function __invoke(CarbonImmutable $today): Builder
    {
        return $this->eligible($today);
    }

    public function fillMissingDates(): int
    {
        $filled = 0;
        Placement::query()->whereNull('purge_after')->orderBy('id')->each(function (Placement $placement) use (&$filled): void {
            $date = $this->computePurgeAfter->forPlacement($placement);
            if ($date !== null) {
                // Query update: no observer side effects (status, completeness) on a date fix.
                Placement::query()->whereKey($placement->id)->update(['purge_after' => $date->toDateString()]);
                $filled++;
            }
        });

        return $filled;
    }

    /** Recomputes every purge_after (after changing the P-5 anchor or the retention years). */
    public function recomputeAll(): int
    {
        $changed = 0;
        Placement::query()->orderBy('id')->each(function (Placement $placement) use (&$changed): void {
            $date = $this->computePurgeAfter->forPlacement($placement)?->toDateString();
            if ($date !== null && $date !== $placement->purge_after?->toDateString()) {
                Placement::query()->whereKey($placement->id)->update(['purge_after' => $date]);
                $changed++;
            }
        });

        return $changed;
    }

    /** @return Builder<Placement> */
    public function upcoming(CarbonImmutable $today): Builder
    {
        return Placement::query()->whereNotNull('purge_after')
            ->whereDate('purge_after', '<=', $today->addDays(self::noticeDays())->toDateString());
    }

    /** @return Builder<Placement> */
    public function toNotify(CarbonImmutable $today): Builder
    {
        return $this->upcoming($today)->whereNull('purge_notified_at');
    }

    /** @return Builder<Placement> */
    public function due(CarbonImmutable $today): Builder
    {
        return Placement::query()->whereNotNull('purge_after')->whereDate('purge_after', '<=', $today->toDateString());
    }

    /** @return Builder<Placement> */
    public function eligible(CarbonImmutable $today): Builder
    {
        return $this->due($today)
            ->whereNotNull('purge_notified_at')
            ->where('purge_notified_at', '<=', $today->endOfDay()->subDays(self::noticeDays()));
    }

    /** @return Builder<Placement> */
    public function awaitingNotice(CarbonImmutable $today): Builder
    {
        return $this->due($today)->whereNotIn('id', $this->eligible($today)->select('id'));
    }

    public static function noticeDays(): int
    {
        return max(0, (int) config('dual.retention.notice_days', 30));
    }
}
