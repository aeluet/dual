<?php

namespace App\Livewire\Dashboard;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Models\Task;
use App\Livewire\Tasks\AdminOverview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin start page (RF-DSH-03, A-5, C-10): number of companies, students in Orokorra and
 * Intentsiboa, breakdown by cycle and academic year, incomplete placements, tasks overdue
 * (> 7 days, as in the E8 admin lists) by tutor and follow-ups flagged with an incident.
 * Figures and names only: no tutoring content (the incident text is never shown, C-10).
 */
class AdminHome extends Component
{
    public const INCIDENTS = 50;

    /** Academic year id, or 'all'. Empty = the current academic year. */
    #[Url(as: 'year')]
    public string $year = '';

    public function mount(): void
    {
        $this->authorize('viewAdminDashboard');
    }

    /** @return Builder<Placement> */
    private function scope(?int $yearId): Builder
    {
        /** @var User $admin */
        $admin = auth()->user();

        return Placement::visibleTo($admin)
            ->where('placements.status', '!=', PlacementStatus::Withdrawn->value)
            ->when($yearId !== null, fn (Builder $q) => $q->where('placements.academic_year_id', $yearId));
    }

    public function render(): View
    {
        $this->authorize('viewAdminDashboard');

        $years = AcademicYear::query()->orderByDesc('start_year')->get(['id', 'code', 'start_year']);
        $current = AcademicYear::query()->current()->value('id');
        $yearId = match (true) {
            $this->year === 'all' => null,
            $this->year !== '' && $years->contains('id', (int) $this->year) => (int) $this->year,
            default => $current !== null ? (int) $current : null,
        };

        $base = $this->scope($yearId);

        $companies = (clone $base)->whereNotNull('placements.company_id')->distinct()->count('placements.company_id');

        $byModality = (clone $base)->selectRaw('placements.modality as modality, count(*) as total')
            ->groupBy('placements.modality')->pluck('total', 'modality');
        $modalities = [];
        foreach (Modality::cases() as $modality) {
            $modalities[$modality->value] = ['label' => $modality->label(), 'total' => (int) ($byModality[$modality->value] ?? 0)];
        }

        $breakdown = $this->breakdown(clone $base);

        $incomplete = (clone $base)->whereNull('placements.completed_at')->count();
        $withoutTutor = (clone $base)->whereNull('placements.tutor_id')->count();

        $overdue = Task::query()->pending()
            ->whereDate('due_on', '<', CarbonImmutable::today()->subDays(AdminOverview::OVERDUE_DAYS)->toDateString())
            ->whereIn('placement_id', (clone $base)->select('placements.id'))
            ->with('placement.tutor:id,name')
            ->get(['id', 'placement_id'])
            ->groupBy(fn (Task $t): int => (int) $t->placement->tutor_id)
            ->map(fn (Collection $tasks): array => ['tutor' => $tasks->first()?->placement->tutor?->name, 'count' => $tasks->count()])
            ->sortByDesc('count')
            ->values();

        $incidents = FollowUp::query()
            ->where('has_incident', true)
            ->whereIn('placement_id', (clone $base)->select('placements.id'))
            ->with(['placement.student', 'placement.tutor:id,name', 'placement.cycle:id,code'])
            ->latest('updated_at')
            ->limit(self::INCIDENTS)
            ->get(['id', 'placement_id', 'sequence', 'held_on', 'status', 'updated_at']);

        return view('livewire.dashboard.admin-home', [
            'years' => $years,
            'selectedYear' => $this->year === 'all' ? 'all' : (string) ($yearId ?? 'all'),
            'total' => (clone $base)->count(),
            'companies' => $companies,
            'modalities' => $modalities,
            'breakdown' => $breakdown,
            'incomplete' => $incomplete,
            'withoutTutor' => $withoutTutor,
            'overdue' => $overdue,
            'overdueDays' => AdminOverview::OVERDUE_DAYS,
            'incidents' => $incidents,
        ]);
    }

    /**
     * Placements per academic year and cycle, split by modality.
     *
     * @param  Builder<Placement>  $base
     * @return list<array{year: string, cycle: string, orokorra: int, intentsiboa: int, total: int}>
     */
    private function breakdown(Builder $base): array
    {
        $rows = $base->selectRaw('placements.academic_year_id as year_id, placements.cycle_id as cycle_id, placements.modality as modality, count(*) as total')
            ->groupBy('placements.academic_year_id', 'placements.cycle_id', 'placements.modality')
            ->toBase()->get();

        $years = AcademicYear::query()->whereKey($rows->pluck('year_id')->unique()->all())->get(['id', 'code', 'start_year'])->keyBy('id');
        $cycles = Cycle::query()->whereKey($rows->pluck('cycle_id')->unique()->all())->get(['id', 'code'])->keyBy('id');

        $table = [];
        $order = [];
        foreach ($rows as $row) {
            $yearId = (int) $row->year_id;
            $cycleId = (int) $row->cycle_id;
            $key = $yearId.'-'.$cycleId;
            if (! isset($table[$key])) {
                $cycle = (string) ($cycles->get($cycleId)->code ?? '');
                $table[$key] = ['year' => (string) ($years->get($yearId)->code ?? ''), 'cycle' => $cycle, 'orokorra' => 0, 'intentsiboa' => 0, 'total' => 0];
                $order[$key] = sprintf('%06d|%s', 999999 - (int) ($years->get($yearId)->start_year ?? 0), $cycle);
            }
            $total = (int) $row->total;
            $modality = (string) $row->modality;
            if ($modality === Modality::Orokorra->value) {
                $table[$key]['orokorra'] += $total;
            } elseif ($modality === Modality::Intentsiboa->value) {
                $table[$key]['intentsiboa'] += $total;
            }
            $table[$key]['total'] += $total;
        }

        asort($order);
        $sorted = [];
        foreach (array_keys($order) as $key) {
            $sorted[] = $table[$key];
        }

        return $sorted;
    }
}
