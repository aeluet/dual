<?php

namespace App\Domain\Imports\Apply;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Imports\Enums\ImportRowResolution;
use App\Domain\Imports\Enums\ImportRowStatus;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportRows;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use Carbon\CarbonImmutable;

/**
 * Applies a parsed .xlsm import (RF-IMP-03..06, -09). Runs inside ApplyImportJob's transaction.
 * Upsert by natural keys: student = DNI (blind index), company = CIF, placement = student + academic year.
 *
 * WHITELIST (RF-IMP-06): only the columns below are ever written from the Excel. Tutor, student email,
 * instructor, modality (after creation), documents and tutoring data are never touched.
 */
final class ApplyPlacementsImport
{
    /** Placement columns written by the import. */
    public const PLACEMENT_FIELDS = [
        'cycle_id', 'company_id', 'contract_type', 'starts_on', 'ends_on', 'withdrawn_on', 'withdrawal_reason',
        'prior_company_cif', 'prior_company_name', 'prior_starts_on', 'prior_ends_on', 'prior_hours', 'raw_import',
    ];

    /** Student columns written by the import (email is NOT one of them). */
    public const STUDENT_FIELDS = ['first_name', 'last_name_1', 'last_name_2', 'sex'];

    /**
     * Stored in placements.imported_fields: the fields the placement file marks as "from the Excel" (RF-EXP-02).
     * raw_import is internal and not listed.
     */
    public const IMPORTED_FIELDS = [
        'dni', 'first_name', 'last_name_1', 'last_name_2', 'sex',
        'academic_year_id', 'cycle_id', 'company_id', 'contract_type', 'starts_on', 'ends_on', 'withdrawn_on', 'withdrawal_reason',
        'prior_company_cif', 'prior_company_name', 'prior_starts_on', 'prior_ends_on', 'prior_hours',
    ];

    /**
     * @return array<string, int>
     */
    public function __invoke(ImportRun $run): array
    {
        $counters = ['created' => 0, 'updated' => 0, 'linked' => 0, 'unchanged' => 0, 'discarded' => 0, 'failed' => 0];

        $run->rows()->get()->each(function (ImportRow $row) use (&$counters): void {
            $decision = ImportRows::decision($row);

            if ($decision === ImportRows::APPLY) {
                $existed = ($row->payload['placement_id'] ?? null) !== null;
                $placement = $this->applyRow($row->payload);
                $row->fill(['status' => ImportRowStatus::Applied, 'target_type' => Placement::class, 'target_id' => $placement->id])->save();
                $counters[match (true) {
                    $row->resolution === ImportRowResolution::Link => 'linked',
                    $existed => 'updated',
                    default => 'created',
                }]++;

                return;
            }

            [$status, $counter] = match ($decision) {
                ImportRows::NOOP => [ImportRowStatus::Applied, 'unchanged'],
                ImportRows::DISCARD => [ImportRowStatus::Discarded, 'discarded'],
                default => [ImportRowStatus::Failed, 'failed'],
            };
            $row->update(['status' => $status]);
            $counters[$counter]++;
        });

        return $counters;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyRow(array $payload): Placement
    {
        /** @var array<string, mixed> $data */
        $data = $payload['data'];

        $year = $this->academicYear((int) $data['start_year']);
        $company = $this->company($data);

        $student = Student::findByDni((string) $data['dni']) ?? new Student(['dni' => (string) $data['dni']]);
        $student->fill(array_intersect_key($data, array_flip(self::STUDENT_FIELDS)));
        $student->save();

        $placement = Placement::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $year->id)
            ->first();

        if ($placement === null) {
            // RF-IMP-03: every imported placement enters as Intentsiboa, source = import.
            $placement = new Placement([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'modality' => Modality::Intentsiboa,
                'source' => PlacementSource::Import,
            ]);
        }

        $withdrawnOn = null;
        if ($data['withdrawn']) {
            $withdrawnOn = $data['withdrawn_on'] ?? $placement->withdrawn_on?->format('Y-m-d') ?? CarbonImmutable::today()->format('Y-m-d');
        }

        $values = [
            'cycle_id' => (int) $payload['cycle_id'],
            'company_id' => $company !== null ? $company->id : $placement->company_id,
            'contract_type' => $data['contract_type'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'withdrawn_on' => $withdrawnOn,
            'withdrawal_reason' => $data['withdrawal_reason'],
            'prior_company_cif' => $data['prior_company_cif'],
            'prior_company_name' => $data['prior_company_name'],
            'prior_starts_on' => $data['prior_starts_on'],
            'prior_ends_on' => $data['prior_ends_on'],
            'prior_hours' => $data['prior_hours'],
            'raw_import' => $data['raw_import'] === [] ? null : $data['raw_import'],
        ];

        $placement->fill(array_intersect_key($values, array_flip(self::PLACEMENT_FIELDS)));
        $placement->imported_fields = self::IMPORTED_FIELDS;
        $placement->save(); // observer: status (baja when withdrawn_on is set, RF-IMP-09) and purge_after (A-7)

        return $placement;
    }

    private function academicYear(int $startYear): AcademicYear
    {
        return AcademicYear::query()->firstOrCreate(['start_year' => $startYear], [
            'code' => AcademicYear::codeFor($startYear),
            'starts_on' => CarbonImmutable::create($startYear, 9, 1),
            'ends_on' => CarbonImmutable::create($startYear + 1, 6, 30),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function company(array $data): ?Company
    {
        if ($data['cif'] === null) {
            return null;
        }

        $company = Company::query()->firstOrNew(['cif' => (string) $data['cif']]);
        $company->fill(['name' => (string) ($data['company_name'] ?? $company->name), 'territory' => $data['territory']]);
        $company->save();

        return $company;
    }
}
