<?php

namespace App\Domain\Placements\Support;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Shared\Normalizers\Dni;
use App\Domain\Shared\Normalizers\Text;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filters of the "Mis alumnos" list, the bulk assignment screen and the Excel export
 * (RF-LST-02, RF-TUT-01). Applied on top of Placement::visibleTo() — never instead of it.
 * Every value is bound as a parameter (SEC-13).
 */
final readonly class PlacementFilters
{
    public const NO_TUTOR = 'none';

    public function __construct(
        public ?int $academicYearId = null,
        public ?int $cycleId = null,
        public ?string $modality = null,
        public ?string $company = null,
        public int|string|null $tutor = null,
        public ?string $status = null,
        public ?string $contractType = null,
        public ?string $search = null,
        public bool $allowDniSearch = false,
    ) {}

    /** @param  array<string, mixed>  $values */
    public static function fromArray(array $values, bool $allowDniSearch = false): self
    {
        $int = fn (string $key): ?int => isset($values[$key]) && is_numeric($values[$key]) ? (int) $values[$key] : null;
        $str = fn (string $key): ?string => isset($values[$key]) && is_scalar($values[$key]) && trim((string) $values[$key]) !== '' ? trim((string) $values[$key]) : null;

        $tutor = $str('tutor');

        return new self(
            academicYearId: $int('year'),
            cycleId: $int('cycle'),
            modality: $str('modality'),
            company: $str('company'),
            tutor: $tutor === self::NO_TUTOR ? self::NO_TUTOR : ($tutor !== null && ctype_digit($tutor) ? (int) $tutor : null),
            status: $str('status'),
            contractType: $str('contract'),
            search: $str('search'),
            allowDniSearch: $allowDniSearch,
        );
    }

    /**
     * @param  Builder<Placement>  $query
     * @return Builder<Placement>
     */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->academicYearId !== null, fn (Builder $q) => $q->where('placements.academic_year_id', $this->academicYearId))
            ->when($this->cycleId !== null, fn (Builder $q) => $q->where('placements.cycle_id', $this->cycleId))
            ->when($this->modality !== null, fn (Builder $q) => $q->where('placements.modality', $this->modality))
            ->when($this->status !== null, fn (Builder $q) => $q->where('placements.status', $this->status))
            ->when($this->contractType !== null, fn (Builder $q) => $q->where('placements.contract_type', $this->contractType))
            ->when($this->tutor === self::NO_TUTOR, fn (Builder $q) => $q->whereNull('placements.tutor_id'))
            ->when(is_int($this->tutor), fn (Builder $q) => $q->where('placements.tutor_id', $this->tutor))
            ->when($this->company !== null, fn (Builder $q) => $q->whereHas('company', function (Builder $c): void {
                $term = '%'.$this->escapeLike(Text::fold((string) $this->company)).'%';
                $c->where('name_normalized', 'like', $term)->orWhere('cif', 'like', '%'.$this->escapeLike(strtoupper((string) $this->company)).'%');
            }))
            ->when($this->search !== null, fn (Builder $q) => $this->applySearch($q, (string) $this->search));
    }

    /**
     * Name search (any part), or exact DNI/NIE through the blind index (admin only, RF-LST-02):
     * the DNI is never compared in clear and never stored in the URL beyond the form value.
     *
     * @param  Builder<Placement>  $query
     */
    private function applySearch(Builder $query, string $term): void
    {
        if ($this->allowDniSearch && Dni::isValid($term)) {
            $query->whereIn('placements.student_id', Student::query()->select('id')->whereDni($term));

            return;
        }

        $words = array_filter(explode(' ', Text::squish($term)));
        $query->whereHas('student', function (Builder $s) use ($words): void {
            foreach ($words as $word) {
                $like = '%'.$this->escapeLike($word).'%';
                $s->where(fn (Builder $w) => $w->where('first_name', 'like', $like)
                    ->orWhere('last_name_1', 'like', $like)
                    ->orWhere('last_name_2', 'like', $like));
            }
        });
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    public function isEmpty(): bool
    {
        return $this->academicYearId === null && $this->cycleId === null && $this->modality === null && $this->company === null
            && $this->tutor === null && $this->status === null && $this->contractType === null && $this->search === null;
    }
}
