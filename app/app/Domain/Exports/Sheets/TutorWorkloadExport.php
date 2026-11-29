<?php

namespace App\Domain\Exports\Sheets;

use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskStatus;
use App\Domain\Tasks\Models\Task;
use App\Models\User;
use App\Support\Spreadsheet\SafeCell;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * E16 · workload of each tutor in an academic year (ADR-0021): placements by status and modality,
 * pending and overdue tasks. Names and cycle codes only — no e-mails, DNI or phones.
 * One extra row for the placements without a tutor. Aggregated in the database (group by).
 */
final class TutorWorkloadExport implements FromArray, WithHeadings
{
    public const COLUMNS = [
        'tutor', 'cycles', 'placements', 'pendiente_inicio', 'plan_pendiente', 'en_curso', 'evaluacion_pendiente',
        'cerrado', 'baja', 'orokorra', 'intentsiboa', 'tasks_pending', 'tasks_overdue',
    ];

    public function __construct(private readonly ?int $academicYearId, private readonly CarbonImmutable $today) {}

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $key): string => (string) __('exports.columns.'.$key), self::COLUMNS);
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
        $byTutor = [];
        $placements = Placement::query()
            ->when($this->academicYearId !== null, fn ($q) => $q->where('academic_year_id', $this->academicYearId))
            ->selectRaw('tutor_id, status, modality, count(*) as n')
            ->groupBy('tutor_id', 'status', 'modality')
            ->toBase()->get();

        foreach ($placements as $row) {
            $key = $row->tutor_id === null ? 0 : (int) $row->tutor_id;
            $byTutor[$key] ??= self::emptyCounts();
            $n = (int) $row->n;
            $byTutor[$key]['placements'] += $n;
            $byTutor[$key][(string) $row->status] = ($byTutor[$key][(string) $row->status] ?? 0) + $n;
            $byTutor[$key][$row->modality === Modality::Intentsiboa->value ? 'intentsiboa' : 'orokorra'] += $n;
        }

        $tasks = Task::query()
            ->join('placements', 'placements.id', '=', 'tasks.placement_id')
            ->where('tasks.status', TaskStatus::Pending->value)
            ->when($this->academicYearId !== null, fn ($q) => $q->where('placements.academic_year_id', $this->academicYearId))
            ->whereNotIn('placements.status', [PlacementStatus::Withdrawn->value, PlacementStatus::Closed->value])
            ->selectRaw('placements.tutor_id as tutor_id, count(*) as pending, sum(case when tasks.due_on < ? then 1 else 0 end) as overdue', [$this->today->toDateString()])
            ->groupBy('placements.tutor_id')
            ->toBase()->get();

        foreach ($tasks as $row) {
            $key = $row->tutor_id === null ? 0 : (int) $row->tutor_id;
            $byTutor[$key] ??= self::emptyCounts();
            $byTutor[$key]['tasks_pending'] = (int) $row->pending;
            $byTutor[$key]['tasks_overdue'] = (int) $row->overdue;
        }

        $tutors = User::query()
            ->where(fn ($q) => $q->role(Role::Tutor->value)->orWhereIn('id', array_keys($byTutor)))
            ->with(['cycles' => fn ($q) => $q->orderBy('code')])
            ->orderBy('name')
            ->get();

        $rows = [];
        foreach ($tutors as $tutor) {
            $rows[] = $this->row($tutor->name, $tutor->cycles->pluck('code')->implode(', '), $byTutor[$tutor->id] ?? self::emptyCounts());
        }
        if (isset($byTutor[0])) {
            $rows[] = $this->row((string) __('exports.no_tutor'), '', $byTutor[0]);
        }

        return $rows;
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<string>
     */
    private function row(string $name, string $cycles, array $counts): array
    {
        $cells = [$name, $cycles];
        foreach (array_slice(self::COLUMNS, 2) as $key) {
            $cells[] = (string) ($counts[$key] ?? 0);
        }

        return array_values(SafeCell::row($cells));
    }

    /** @return array<string, int> */
    private static function emptyCounts(): array
    {
        return array_fill_keys(array_slice(self::COLUMNS, 2), 0);
    }
}
