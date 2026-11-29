<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Models\Placement;
use App\Domain\Retention\Enums\ReportArchiveStatus;
use App\Domain\Retention\Exceptions\NothingToArchive;
use App\Domain\Retention\Jobs\BuildReportArchive;
use App\Domain\Retention\Models\ReportArchive;
use App\Models\User;
use App\Support\Logging\SecurityLog;

/**
 * RF-INF-03: queues the ZIP of the student reports of a cycle and academic year. Authorisation
 * (ReportArchivePolicy::create, admin) is checked by the caller and again by the job. A request
 * for a cycle/year that already has a pending ZIP returns that one instead of queuing another.
 *
 * @throws NothingToArchive when the cycle has no placements that year
 */
final class RequestReportArchive
{
    public function __invoke(AcademicYear $year, Cycle $cycle, User $by): ReportArchive
    {
        $count = Placement::query()->where('academic_year_id', $year->id)->where('cycle_id', $cycle->id)->count();
        if ($count === 0) {
            throw new NothingToArchive;
        }

        $pending = ReportArchive::query()
            ->where('academic_year_id', $year->id)->where('cycle_id', $cycle->id)
            ->where('status', ReportArchiveStatus::Pending->value)
            ->first();
        if ($pending !== null) {
            return $pending;
        }

        $archive = ReportArchive::query()->create([
            'academic_year_id' => $year->id,
            'cycle_id' => $cycle->id,
            'requested_by' => $by->id,
            'status' => ReportArchiveStatus::Pending,
            'placements_count' => $count,
        ]);

        SecurityLog::event('report_archive_requested', ['archive_id' => $archive->id, 'academic_year_id' => $year->id, 'cycle_id' => $cycle->id]);
        BuildReportArchive::dispatch($archive->id, $by->id);

        return $archive;
    }
}
