<?php

namespace App\Domain\Imports\Preview;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Imports\Support\Issue;
use App\Domain\Imports\Support\ParseResult;
use App\Domain\Imports\Support\RowVerdict;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementPeriod;
use App\Domain\Shared\Normalizers\CompanyName;
use App\Domain\Shared\Normalizers\PersonName;
use Illuminate\Database\Eloquent\Builder;

/**
 * Preview of the calendar .xls (RF-CAL-02/03, A-9, C-17). The periods of one student in one block form
 * one preview row, matched to a placement by normalised name + normalised company + cycle (alias xls_eu),
 * within the academic year of the report. Only a unique match is accepted; anything else is
 * "pending match" and the admin picks the placement by hand. Never matched by name alone.
 */
final class BuildCalendarPreview
{
    /** Columns of placement_periods filled from the file. */
    public const PERIOD_FIELDS = [
        'call_no', 'starts_on', 'ends_on', 'days', 'weekdays', 'slot1_start', 'slot1_end',
        'slot2_start', 'slot2_end', 'rotating_shifts', 'hours_per_day', 'total_hours',
    ];

    public function __invoke(ImportRun $run, ParseResult $result): void
    {
        $groups = [];
        $current = null;

        foreach ($result->rows as $row) {
            $data = $row->data;
            $key = implode('|', [$data['cycle_name'], $data['student_name'] ?? '#'.$row->rowNo, $data['company_name'] ?? '']);

            if ($row->hasErrors() && ($data['student_name'] ?? null) === null) {
                $groups[] = ['row_no' => $row->rowNo, 'key' => null, 'data' => $this->groupData($data), 'issues' => $row->issues, 'periods' => [], 'rows' => [$row->rowNo]];
                $current = null;

                continue;
            }

            if ($current === null || $groups[$current]['key'] !== $key) {
                $groups[] = ['row_no' => $row->rowNo, 'key' => $key, 'data' => $this->groupData($data), 'issues' => [], 'periods' => [], 'rows' => []];
                $current = array_key_last($groups);
            }

            $groups[$current]['periods'][] = array_intersect_key($data, array_flip(self::PERIOD_FIELDS));
            $groups[$current]['rows'][] = $row->rowNo;
            foreach ($row->issues as $issue) {
                $groups[$current]['issues'][] = $issue + ['params' => []];
            }
        }

        $stored = [];
        foreach ($groups as $group) {
            $stored[] = [
                'row_no' => $group['row_no'],
                'data' => $group['data'] + ['periods' => $group['periods'], 'rows' => $group['rows']],
                'issues' => $group['issues'],
            ];
        }

        ImportRows::write($run, $this->evaluateAll($run, $stored));
    }

    public function refresh(ImportRun $run): void
    {
        $stored = [];
        foreach ($run->rows()->get() as $row) {
            $stored[] = ['row_no' => $row->row_no, 'data' => $row->payload['data'] ?? [], 'issues' => $row->payload['parser_issues'] ?? []];
        }

        ImportRows::write($run, $this->evaluateAll($run, $stored));
    }

    /**
     * Placements the admin may choose for a pending row: the candidates found, otherwise every placement
     * of the same cycle and academic year.
     *
     * @param  array<string, mixed>  $payload
     * @return Builder<Placement>
     */
    public static function optionsQuery(array $payload): Builder
    {
        $query = Placement::query()->with(['student', 'company']);
        $candidates = $payload['candidates'] ?? [];

        if ($candidates !== []) {
            return $query->whereKey($candidates);
        }

        if (! isset($payload['cycle_id'])) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('cycle_id', (int) $payload['cycle_id']);
        if (isset($payload['year'])) {
            $query->whereHas('academicYear', fn (Builder $q) => $q->where('start_year', (int) $payload['year']));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function groupData(array $data): array
    {
        return [
            'cycle_name' => $data['cycle_name'] ?? null,
            'course' => $data['course'] ?? null,
            'student_name' => $data['student_name'] ?? null,
            'company_name' => $data['company_name'] ?? null,
        ];
    }

    /**
     * @param  list<array{row_no: int, data: array<string, mixed>, issues: list<array{level: string, key: string, params: array<string, scalar|null>}>}>  $groups
     * @return list<RowVerdict>
     */
    private function evaluateAll(ImportRun $run, array $groups): array
    {
        $year = $run->summary['year'] ?? null;
        $cycles = [];
        $verdicts = [];
        $matchedBy = []; // placement id => list of verdict indexes

        foreach ($groups as $group) {
            $data = $group['data'];
            $issues = $group['issues'];
            $payload = ['data' => $data, 'parser_issues' => $group['issues'], 'year' => $year, 'candidates' => []];

            $cycleName = (string) ($data['cycle_name'] ?? '');
            $cycles[$cycleName] ??= CycleAlias::resolve($cycleName) ?? false;
            $cycle = $cycles[$cycleName];

            if ($cycle === false) {
                $issues[] = Issue::error('import_calendar.errors.unknown_cycle', ['name' => $cycleName]);
                $payload['flags'] = ['needs_alias' => $cycleName];
            } else {
                $payload['cycle_id'] = $cycle->id;
            }

            if (Issue::hasErrors($issues) || ! $cycle instanceof Cycle) {
                $verdicts[] = new RowVerdict($group['row_no'], ImportRowAction::Error, $payload, $issues);

                continue;
            }

            $byName = $this->candidates($cycle, $year, (string) $data['student_name']);
            $companyKey = CompanyName::normalize((string) ($data['company_name'] ?? ''));
            $exact = array_values(array_filter($byName, fn (Placement $p): bool => $p->company?->name_normalized === $companyKey));

            if (count($exact) === 1) {
                $placement = $exact[0];
                $payload['placement_id'] = $placement->id;
                $payload['display'] = ['placement' => $placement->student?->full_name, 'company' => $placement->company?->name];
                $action = $this->compare($placement, $data['periods']);
                $verdicts[] = new RowVerdict($group['row_no'], $action, $payload, $issues, Placement::class, $placement->id);
                $matchedBy[$placement->id][] = array_key_last($verdicts);

                continue;
            }

            $issues[] = Issue::warning(match (true) {
                count($exact) > 1 => 'import_calendar.warnings.ambiguous',
                $byName !== [] => 'import_calendar.warnings.company_mismatch',
                default => 'import_calendar.warnings.no_match',
            }, ['count' => max(count($exact), count($byName))]);
            $payload['candidates'] = array_map(fn (Placement $p): int => $p->id, count($exact) > 1 ? $exact : $byName);
            $verdicts[] = new RowVerdict($group['row_no'], ImportRowAction::PendingMatch, $payload, $issues);
        }

        // Two groups of the file pointing at the same placement: neither is accepted.
        foreach ($matchedBy as $placementId => $indexes) {
            if (count($indexes) < 2) {
                continue;
            }
            foreach ($indexes as $i) {
                $v = $verdicts[$i];
                $payload = $v->payload;
                unset($payload['placement_id']);
                $payload['candidates'] = [$placementId];
                $verdicts[$i] = new RowVerdict($v->rowNo, ImportRowAction::PendingMatch, $payload,
                    [...$v->issues, Issue::warning('import_calendar.warnings.same_placement')]);
            }
        }

        return $verdicts;
    }

    /**
     * @return list<Placement>
     */
    private function candidates(Cycle $cycle, ?int $year, string $studentName): array
    {
        $query = Placement::query()
            ->where('cycle_id', $cycle->id)
            ->whereHas('student', fn (Builder $q) => $q->where('match_name', PersonName::normalize($studentName)))
            ->with(['student', 'company']);

        if ($year !== null) {
            $query->whereHas('academicYear', fn (Builder $q) => $q->where('start_year', $year));
        }

        return $query->limit(20)->get()->all();
    }

    /**
     * @param  list<array<string, mixed>>  $periods
     */
    private function compare(Placement $placement, array $periods): ImportRowAction
    {
        $existing = $placement->periods()->get();
        if ($existing->isEmpty()) {
            return ImportRowAction::Create;
        }

        return self::canonical($existing->map(fn (PlacementPeriod $p) => self::periodValues($p))->all()) === self::canonical($periods)
            ? ImportRowAction::Unchanged
            : ImportRowAction::Update;
    }

    /**
     * @return array<string, mixed>
     */
    public static function periodValues(PlacementPeriod $p): array
    {
        $time = fn (?string $t): ?string => $t === null ? null : substr($t, 0, 5);

        return [
            'call_no' => $p->call_no,
            'starts_on' => $p->starts_on->format('Y-m-d'),
            'ends_on' => $p->ends_on->format('Y-m-d'),
            'days' => $p->days,
            'weekdays' => $p->weekdays,
            'slot1_start' => $time($p->slot1_start),
            'slot1_end' => $time($p->slot1_end),
            'slot2_start' => $time($p->slot2_start),
            'slot2_end' => $time($p->slot2_end),
            'rotating_shifts' => $p->rotating_shifts,
            'hours_per_day' => $p->hours_per_day === null ? null : number_format((float) $p->hours_per_day, 2, '.', ''),
            'total_hours' => $p->total_hours,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $periods
     */
    private static function canonical(array $periods): string
    {
        $rows = array_map(function (array $p): string {
            $values = [];
            foreach (self::PERIOD_FIELDS as $f) {
                $v = $p[$f] ?? null;
                $values[] = is_array($v) ? implode(',', $v) : (is_bool($v) ? (int) $v : (string) $v);
            }

            return implode('|', $values);
        }, $periods);
        sort($rows);

        return implode("\n", $rows);
    }
}
