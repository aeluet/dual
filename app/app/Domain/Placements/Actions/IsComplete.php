<?php

namespace App\Domain\Placements\Actions;

use App\Domain\Placements\Models\Placement;

/**
 * "Ficha completa" (spec §8.1): mandatory import data (DNI, first name, last name 1,
 * cycle, academic year, company, dates) AND a current tutor. Email is NOT part of it.
 */
final class IsComplete
{
    public function __invoke(Placement $placement): bool
    {
        return $this->missing($placement) === [];
    }

    /**
     * Missing requirement keys, in display order. Labels: __('placements.missing.<key>').
     *
     * @return list<string>
     */
    public function missing(Placement $placement): array
    {
        $placement->loadMissing('student');
        $student = $placement->student;

        $checks = [
            'dni' => $student !== null && filled($student->dni_hash),
            'first_name' => $student !== null && filled($student->first_name),
            'last_name_1' => $student !== null && filled($student->last_name_1),
            'cycle' => ! empty($placement->cycle_id),
            'academic_year' => ! empty($placement->academic_year_id),
            'company' => $placement->company_id !== null,
            'dates' => $placement->starts_on !== null && $placement->ends_on !== null,
            'tutor' => $placement->tutor_id !== null,
        ];

        return array_keys(array_filter($checks, static fn (bool $ok): bool => ! $ok));
    }
}
