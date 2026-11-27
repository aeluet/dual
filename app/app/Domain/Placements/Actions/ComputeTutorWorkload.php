<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Placements\Enums\PlacementStatus;
use App\Domain\Placements\Models\Placement;

/**
 * RF-TUT-02: workload of each tutor = number of current placements (current academic year,
 * not closed and not withdrawn). One grouped query.
 */
final class ComputeTutorWorkload
{
    /**
     * @param  list<int>|null  $tutorIds  restrict to these tutors (null = all)
     * @return array<int, int> tutor id => placements
     */
    public function __invoke(?array $tutorIds = null, ?int $academicYearId = null): array
    {
        $academicYearId ??= AcademicYear::query()->current()->value('id');

        $query = Placement::query()
            ->whereNotNull('tutor_id')
            ->whereNotIn('status', [PlacementStatus::Closed->value, PlacementStatus::Withdrawn->value])
            ->when($academicYearId !== null, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($tutorIds !== null, fn ($q) => $q->whereIn('tutor_id', $tutorIds === [] ? [0] : $tutorIds))
            ->groupBy('tutor_id')
            ->selectRaw('tutor_id, count(*) as aggregate');

        $loads = [];
        foreach ($query->toBase()->get() as $row) {
            $loads[(int) $row->tutor_id] = (int) $row->aggregate;
        }

        return $loads;
    }
}
