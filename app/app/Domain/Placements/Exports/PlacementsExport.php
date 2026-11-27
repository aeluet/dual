<?php

namespace App\Domain\Placements\Exports;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\PlacementFilters;
use App\Models\User;
use App\Support\Spreadsheet\SafeCell;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * RF-LST-03 (DEBERÍA): Excel of the filtered list, admin only (checked by the caller).
 * Data minimisation: no DNI, no emails or phones — the same columns as the screen plus dates.
 * Cells are protected against formula injection (SafeCell + FormulaSafeValueBinder, M2).
 */
final class PlacementsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly User $user, private readonly PlacementFilters $filters) {}

    /** @return Collection<int, Placement> */
    public function collection(): Collection
    {
        return $this->filters->apply(Placement::visibleTo($this->user))
            ->with(['student', 'cycle', 'company', 'tutor', 'academicYear'])
            ->orderBy('id')
            ->get();
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $key): string => (string) __('students.export.columns.'.$key), [
            'student', 'year', 'cycle', 'company', 'cif', 'modality', 'contract', 'starts_on', 'ends_on', 'status', 'tutor',
        ]);
    }

    /**
     * @param  Placement  $row
     * @return list<string>
     */
    public function map(mixed $row): array
    {
        return SafeCell::row([
            $row->student->full_name,
            $row->academicYear->code,
            $row->cycle->code,
            $row->company_id === null ? '' : $row->company->name,
            $row->company_id === null ? '' : $row->company->cif,
            $row->modality->label(),
            $row->contract_type?->label() ?? '',
            $row->starts_on?->toDateString() ?? '',
            $row->ends_on?->toDateString() ?? '',
            $row->status->label(),
            $row->tutor_id === null ? '' : $row->tutor->name,
        ]);
    }
}
