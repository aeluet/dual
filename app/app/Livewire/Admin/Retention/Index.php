<?php

namespace App\Livewire\Admin\Retention;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Placements\Actions\ComputePurgeAfter;
use App\Domain\Retention\Actions\PurgeCandidates;
use App\Domain\Retention\Actions\RequestReportArchive;
use App\Domain\Retention\Enums\ReportArchiveStatus;
use App\Domain\Retention\Exceptions\NothingToArchive;
use App\Domain\Retention\Models\PurgeRun;
use App\Domain\Retention\Models\ReportArchive;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * E15 · admin "Retention and archive" screen (route admin.retention.index):
 *  - status of the purge (flag, pending DPO), rules in force and the last dual:purge runs;
 *  - RF-RET-03: placements whose retention ends within notice_days (names: the admin sees the
 *    administrative data), grouped by cycle/year with a "prepare the ZIP" button each;
 *  - RF-INF-03: ZIP of the reports of any cycle/year, queued; list of ZIPs with their expiry.
 * The purge itself is never started from here (only `dual:purge` on the server).
 */
#[Layout('components.layouts.app')]
class Index extends Component
{
    public const LIMIT = 200;

    public ?int $academicYearId = null;

    public ?int $cycleId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', PurgeRun::class);
        $this->authorize('viewAny', ReportArchive::class);
        $this->academicYearId = AcademicYear::query()->orderByDesc('start_year')->value('id');
    }

    public function requestArchive(): void
    {
        $this->authorize('create', ReportArchive::class);
        $this->validate([
            'academicYearId' => ['required', 'integer', 'exists:academic_years,id'],
            'cycleId' => ['required', 'integer', 'exists:cycles,id'],
        ], [], [
            'academicYearId' => __('retention.archives.year'),
            'cycleId' => __('retention.archives.cycle'),
        ]);

        $this->queue((int) $this->academicYearId, (int) $this->cycleId);
    }

    public function requestArchiveFor(int $academicYearId, int $cycleId): void
    {
        $this->authorize('create', ReportArchive::class);
        $this->queue($academicYearId, $cycleId);
    }

    private function queue(int $academicYearId, int $cycleId): void
    {
        /** @var User $user */
        $user = auth()->user();
        $year = AcademicYear::query()->find($academicYearId);
        $cycle = Cycle::query()->find($cycleId);
        if ($year === null || $cycle === null) {
            $this->dispatch('announce', message: __('retention.archives.empty'), level: 'error');

            return;
        }

        $key = 'report-archive:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->dispatch('announce', message: __('retention.archives.throttled'), level: 'error');

            return;
        }
        RateLimiter::hit($key, 300);

        try {
            app(RequestReportArchive::class)($year, $cycle, $user);
        } catch (NothingToArchive) {
            $this->addError('cycleId', __('retention.archives.empty'));
            $this->dispatch('announce', message: __('retention.archives.empty'), level: 'error');

            return;
        }

        $this->dispatch('announce', message: __('retention.archives.queued', ['cycle' => $cycle->code, 'year' => $year->code]), level: 'success');
    }

    public function render(PurgeCandidates $candidates): View
    {
        $this->authorize('viewAny', PurgeRun::class);
        $today = CarbonImmutable::today();

        $upcoming = $candidates->upcoming($today)
            ->with(['student', 'cycle', 'academicYear'])
            ->orderBy('purge_after')->orderBy('id')
            ->limit(self::LIMIT)
            ->get();

        $groups = $upcoming
            ->groupBy(fn ($p): string => $p->academic_year_id.'-'.$p->cycle_id)
            ->map(fn ($group): array => [
                'year_id' => (int) $group->first()->academic_year_id,
                'cycle_id' => (int) $group->first()->cycle_id,
                'year' => (string) $group->first()->academicYear->code,
                'cycle' => (string) $group->first()->cycle->code,
                'count' => $group->count(),
            ])->values();

        $archives = ReportArchive::query()->with(['cycle', 'academicYear'])->latest('id')->limit(20)->get();

        return view('livewire.admin.retention.index', [
            'purgeEnabled' => (bool) config('dual.features.purge'),
            'retentionYears' => (int) config('dual.retention_years', 2),
            'noticeDays' => PurgeCandidates::noticeDays(),
            'anchor' => ComputePurgeAfter::anchor(),
            'today' => $today,
            'runs' => PurgeRun::query()->latest('id')->limit(5)->get(),
            'upcoming' => $upcoming,
            'groups' => $groups,
            'archives' => $archives,
            'polling' => $archives->contains(fn (ReportArchive $a): bool => $a->status === ReportArchiveStatus::Pending),
            'years' => AcademicYear::query()->orderByDesc('start_year')->get(['id', 'code']),
            'cycles' => Cycle::query()->orderBy('code')->get(['id', 'code', 'name_eu']),
        ])->title((string) __('retention.title'));
    }
}
