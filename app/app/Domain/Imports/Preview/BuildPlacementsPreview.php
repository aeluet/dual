<?php

namespace App\Domain\Imports\Preview;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Imports\Enums\ImportRowAction;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Imports\Support\Issue;
use App\Domain\Imports\Support\ParsedRow;
use App\Domain\Imports\Support\ParseResult;
use App\Domain\Imports\Support\RowVerdict;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Shared\Security\DniHasher;
use Carbon\CarbonInterface;

/**
 * Preview of the .xlsm import (RF-IMP-02, -04, -05, -07, -09, -10): one row per student with
 * create / update / unchanged / error / conflict and the reason, plus the diff of the fields that change.
 */
final class BuildPlacementsPreview
{
    /** Fields compared for the diff, in display order. */
    public const DIFF_FIELDS = [
        'first_name', 'last_name_1', 'last_name_2', 'sex',
        'cycle', 'cif', 'company_name', 'territory', 'contract_type', 'starts_on', 'ends_on',
        'withdrawn_on', 'withdrawal_reason',
        'prior_company_cif', 'prior_company_name', 'prior_starts_on', 'prior_ends_on', 'prior_hours', 'raw_import',
    ];

    /** @var array<int, Cycle|null> */
    private array $cycles = [];

    public function __construct(private readonly DniHasher $hasher) {}

    public function __invoke(ImportRun $run, ParseResult $result): void
    {
        $rows = array_map(fn (ParsedRow $r): array => ['row_no' => $r->rowNo, 'data' => $r->data, 'issues' => $r->issues], $result->rows);

        ImportRows::write($run, $this->evaluateAll($rows));
    }

    /** Re-evaluate every stored row from its parsed data (e.g. after creating a cycle alias). */
    public function refresh(ImportRun $run): void
    {
        $rows = [];
        foreach ($run->rows()->get() as $row) {
            $rows[] = ['row_no' => $row->row_no, 'data' => $row->payload['data'] ?? [], 'issues' => $row->payload['parser_issues'] ?? []];
        }

        ImportRows::write($run, $this->evaluateAll($rows));
    }

    /**
     * @param  list<array{row_no: int, data: array<string, mixed>, issues: list<array{level: string, key: string, params: array<string, scalar|null>}>}>  $rows
     * @return list<RowVerdict>
     */
    private function evaluateAll(array $rows): array
    {
        $this->cycles = [];
        $seen = [];
        $verdicts = [];

        foreach ($rows as $row) {
            $verdicts[] = $this->evaluate($row['row_no'], $row['data'], $row['issues'], $seen);
        }

        return $verdicts;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{level: string, key: string, params: array<string, scalar|null>}>  $parserIssues
     * @param  array<string, int>  $seen  dni hash => first row number
     */
    private function evaluate(int $rowNo, array $data, array $parserIssues, array &$seen): RowVerdict
    {
        $issues = $parserIssues;
        $payload = [
            'data' => $data,
            'parser_issues' => $parserIssues,
            'display' => $this->display($data),
            'diff' => [],
            'flags' => [],
        ];

        // Duplicated student in the same file
        $hash = $this->hasher->hash((string) ($data['dni'] ?? ''));
        if (($data['dni'] ?? '') !== '' && isset($seen[$hash])) {
            $issues[] = Issue::error('import_placements.errors.duplicate_in_file', ['row' => $seen[$hash]]);
        } elseif (($data['dni'] ?? '') !== '') {
            $seen[$hash] = $rowNo;
        }

        // Cycle (RF-IMP-10)
        $cycle = null;
        if (($data['cycle_name'] ?? '') !== '') {
            $cycle = $this->cycle((string) $data['cycle_name']);
            if ($cycle === null) {
                $issues[] = Issue::error('import_placements.errors.unknown_cycle', ['name' => (string) $data['cycle_name']]);
                $payload['flags']['needs_alias'] = (string) $data['cycle_name'];
            } else {
                $payload['cycle_id'] = $cycle->id;
                $payload['display']['cycle'] = $cycle->code;
            }
        }

        if (Issue::hasErrors($issues)) {
            return new RowVerdict($rowNo, ImportRowAction::Error, $payload, $issues);
        }

        $student = Student::query()->where('dni_hash', $hash)->first();
        $year = AcademicYear::query()->where('start_year', (int) $data['start_year'])->first();
        $placement = null;
        if ($student !== null && $year !== null) {
            $placement = Placement::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->with(['company', 'cycle'])
                ->first();
        }

        $payload['student_id'] = $student?->id;
        $payload['placement_id'] = $placement?->id;
        $payload['diff'] = $this->diff($data, $cycle, $student, $placement);

        // DNI of a student created by hand (RF-IMP-07): propose linking, never duplicate.
        if ($student !== null && ! $student->placements()->where('source', PlacementSource::Import)->exists()) {
            $issues[] = Issue::warning('import_placements.warnings.manual_student');
            $payload['flags']['manual_student'] = true;

            return new RowVerdict($rowNo, ImportRowAction::Conflict, $payload, $issues, $placement ? Placement::class : null, $placement?->id);
        }

        // One student, one company per academic year (RF-IMP-05).
        $currentCif = $placement?->company?->cif;
        if ($placement !== null && $currentCif !== null && $data['cif'] !== null && $currentCif !== $data['cif']) {
            $issues[] = Issue::warning('import_placements.warnings.other_company', ['company' => (string) $placement->company?->name]);
            $payload['flags']['other_company'] = $currentCif;

            return new RowVerdict($rowNo, ImportRowAction::Conflict, $payload, $issues, Placement::class, $placement->id);
        }

        if ($placement === null) {
            return new RowVerdict($rowNo, ImportRowAction::Create, $payload, $issues);
        }

        $action = $payload['diff'] === [] ? ImportRowAction::Unchanged : ImportRowAction::Update;

        return new RowVerdict($rowNo, $action, $payload, $issues, Placement::class, $placement->id);
    }

    private function cycle(string $name): ?Cycle
    {
        $key = crc32($name);
        if (! array_key_exists($key, $this->cycles)) {
            $this->cycles[$key] = CycleAlias::resolve($name);
        }

        return $this->cycles[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    private function display(array $data): array
    {
        $dni = (string) ($data['dni'] ?? '');

        return [
            'name' => trim(trim((string) ($data['last_name_1'] ?? '').' '.(string) ($data['last_name_2'] ?? '')).', '.(string) ($data['first_name'] ?? ''), ', '),
            'dni' => $dni === '' ? null : '•••'.substr($dni, -4),
            'cycle' => (string) ($data['cycle_name'] ?? ''),
            'company' => isset($data['company_name']) ? (string) $data['company_name'] : null,
        ];
    }

    /**
     * Fields that change, old → new (only importable fields: RF-IMP-06).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array{old: string|null, new: string|null}>
     */
    private function diff(array $data, ?Cycle $cycle, ?Student $student, ?Placement $placement): array
    {
        $date = fn (?CarbonInterface $d): ?string => $d?->format('Y-m-d');
        // MySQL re-orders JSON keys: compare sorted.
        $raw = function (mixed $v): ?string {
            if (! is_array($v) || $v === []) {
                return null;
            }
            ksort($v);

            return (string) json_encode($v, JSON_UNESCAPED_UNICODE);
        };

        $old = [
            'first_name' => $student?->first_name,
            'last_name_1' => $student?->last_name_1,
            'last_name_2' => $student?->last_name_2,
            'sex' => $student?->sex,
        ];
        $new = [
            'first_name' => $data['first_name'],
            'last_name_1' => $data['last_name_1'],
            'last_name_2' => $data['last_name_2'],
            'sex' => $data['sex'],
        ];

        if ($placement !== null || $student !== null) {
            $old += [
                'cycle' => $placement?->cycle?->code,
                'cif' => $placement?->company?->cif,
                'company_name' => $placement?->company?->name,
                'territory' => $placement?->company?->territory,
                'contract_type' => $placement?->contract_type?->value,
                'starts_on' => $date($placement?->starts_on),
                'ends_on' => $date($placement?->ends_on),
                'withdrawn_on' => $date($placement?->withdrawn_on),
                'withdrawal_reason' => $placement?->withdrawal_reason,
                'prior_company_cif' => $placement?->prior_company_cif,
                'prior_company_name' => $placement?->prior_company_name,
                'prior_starts_on' => $date($placement?->prior_starts_on),
                'prior_ends_on' => $date($placement?->prior_ends_on),
                'prior_hours' => $placement?->prior_hours === null ? null : (string) $placement->prior_hours,
                'raw_import' => $raw($placement?->raw_import),
            ];
            $new += [
                'cycle' => $cycle?->code,
                'cif' => $data['cif'] ?? $placement?->company?->cif,
                'company_name' => $data['cif'] !== null ? $data['company_name'] : $placement?->company?->name,
                'territory' => $data['cif'] !== null ? $data['territory'] : $placement?->company?->territory,
                'contract_type' => $data['contract_type'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'withdrawn_on' => $data['withdrawn'] ? ($data['withdrawn_on'] ?? $date($placement?->withdrawn_on) ?? '—') : null,
                'withdrawal_reason' => $data['withdrawal_reason'],
                'prior_company_cif' => $data['prior_company_cif'],
                'prior_company_name' => $data['prior_company_name'],
                'prior_starts_on' => $data['prior_starts_on'],
                'prior_ends_on' => $data['prior_ends_on'],
                'prior_hours' => $data['prior_hours'] === null ? null : (string) $data['prior_hours'],
                'raw_import' => $raw($data['raw_import'] === [] ? null : $data['raw_import']),
            ];
        }

        $diff = [];
        foreach (self::DIFF_FIELDS as $field) {
            if (! array_key_exists($field, $new)) {
                continue;
            }
            $o = $old[$field] ?? null;
            $n = $new[$field];
            $o = $o === null || $o === '' ? null : (string) $o;
            $n = $n === null || $n === '' ? null : (string) $n;
            if ($o !== $n) {
                $diff[$field] = ['old' => $o, 'new' => $n];
            }
        }

        // A brand-new student has nothing to compare.
        if ($student === null) {
            return [];
        }

        return $diff;
    }
}
