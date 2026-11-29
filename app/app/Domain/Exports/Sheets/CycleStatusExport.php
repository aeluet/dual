<?php

namespace App\Domain\Exports\Sheets;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use App\Support\Spreadsheet\SafeCell;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * E16 · status of tasks, follow-ups and evaluations per cycle in an academic year (ADR-0021).
 * Counts only: no student data at all. Withdrawn placements are counted apart and left out of
 * the other columns. Aggregated in the database (group by cycle).
 */
final class CycleStatusExport implements FromArray, WithHeadings
{
    public const COLUMNS = [
        'cycle', 'cycle_name', 'placements', 'baja',
        'tasks_pending', 'tasks_overdue', 'tasks_done',
        'follow_ups_pending', 'follow_ups_open', 'follow_ups_closed',
        'evaluations_none', 'evaluations_draft', 'evaluations_completed', 'evaluations_closed',
    ];

    public function __construct(private readonly ?int $academicYearId, private readonly CarbonImmutable $today) {}

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $key): string => (string) __('exports.columns.'.$key), self::COLUMNS);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function scoped(Builder $query, bool $active = true): Builder
    {
        return $query
            ->when($this->academicYearId !== null, fn ($q) => $q->where('placements.academic_year_id', $this->academicYearId))
            ->when($active, fn ($q) => $q->where('placements.status', '!=', PlacementStatus::Withdrawn->value));
    }

    /** @var list<list<string>>|null built once (the job also counts them) */
    private ?array $rows = null;

    /** @return list<list<string>> */
    public function array(): array
    {
        return $this->rows ??= $this->build();
    }

    /** @return list<list<string>> */
    private function build(): array
    {
        $counts = [];
        $add = function (int $cycleId, string $key, int $n) use (&$counts): void {
            $counts[$cycleId] ??= array_fill_keys(array_slice(self::COLUMNS, 2), 0);
            $counts[$cycleId][$key] += $n;
        };

        $placements = $this->scoped(Placement::query(), active: false)
            ->selectRaw('placements.cycle_id as cycle_id, placements.status as status, count(*) as n')
            ->groupBy('placements.cycle_id', 'placements.status')->toBase()->get();
        foreach ($placements as $row) {
            $add((int) $row->cycle_id, $row->status === PlacementStatus::Withdrawn->value ? 'baja' : 'placements', (int) $row->n);
        }

        $tasks = $this->scoped(Task::query()->join('placements', 'placements.id', '=', 'tasks.placement_id'))
            ->selectRaw(
                'placements.cycle_id as cycle_id, tasks.type as type, tasks.status as status, sum(case when tasks.due_on < ? then 1 else 0 end) as late, count(*) as n',
                [$this->today->toDateString()],
            )
            ->groupBy('placements.cycle_id', 'tasks.type', 'tasks.status')->toBase()->get();
        foreach ($tasks as $row) {
            $cycle = (int) $row->cycle_id;
            if ($row->status === TaskStatus::Pending->value) {
                $add($cycle, 'tasks_pending', (int) $row->n);
                $add($cycle, 'tasks_overdue', (int) $row->late);
                if ($row->type === TaskType::FollowUp->value) {
                    $add($cycle, 'follow_ups_pending', (int) $row->n);
                }
            } elseif ($row->status === TaskStatus::Done->value) {
                $add($cycle, 'tasks_done', (int) $row->n);
            }
        }

        $followUps = $this->scoped(FollowUp::query()->join('placements', 'placements.id', '=', 'follow_ups.placement_id'))
            ->selectRaw('placements.cycle_id as cycle_id, follow_ups.status as status, count(*) as n')
            ->groupBy('placements.cycle_id', 'follow_ups.status')->toBase()->get();
        foreach ($followUps as $row) {
            $add((int) $row->cycle_id, 'follow_ups_'.$row->status, (int) $row->n);
        }

        $evaluations = $this->scoped(Evaluation::query()->join('placements', 'placements.id', '=', 'evaluations.placement_id'))
            ->selectRaw('placements.cycle_id as cycle_id, evaluations.status as status, count(*) as n')
            ->groupBy('placements.cycle_id', 'evaluations.status')->toBase()->get();
        foreach ($evaluations as $row) {
            $add((int) $row->cycle_id, 'evaluations_'.$row->status, (int) $row->n);
        }

        $cycles = Cycle::query()->whereIn('id', array_keys($counts))->orderBy('code')->get();

        $rows = [];
        foreach ($cycles as $cycle) {
            $c = $counts[$cycle->id];
            $c['evaluations_none'] = max(0, $c['placements'] - $c['evaluations_draft'] - $c['evaluations_completed'] - $c['evaluations_closed']);
            $cells = [$cycle->code, $cycle->name_eu];
            foreach (array_slice(self::COLUMNS, 2) as $key) {
                $cells[] = (string) $c[$key];
            }
            $rows[] = array_values(SafeCell::row($cells));
        }

        return $rows;
    }
}
