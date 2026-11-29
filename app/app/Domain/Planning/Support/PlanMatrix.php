<?php

namespace App\Domain\Planning\Support;

use App\Support\Ui\ChipVariant;

/**
 * Planning matrix of an individual plan (RF-PLA-04, replaces the Excel "JARDUEREN PLANGINTZA"),
 * built by MatrixBuilder. Plain read-only data, no Eloquent: the same structure feeds the
 * placement-file table and the PDF export (RF-PLA-08, E14).
 *
 *   $matrix->months                         list<MatrixMonth>   column headers, chronological
 *   $matrix->modules[i]                     MatrixModuleRow     number, name (snapshots, lang="eu")
 *     ->outcomes[j]                         MatrixOutcomeRow    number, text, degrees[month key] = 1..5|null, latestDegree
 *       ->activities[k]                     MatrixActivityRow   description, plannedFrom/To, planned[month key] = bool
 *
 * Every degree is shown as number + colour (UX-06): PlanMatrix::degreeVariant($degree).
 */
final readonly class PlanMatrix
{
    /**
     * @param  list<MatrixMonth>  $months
     * @param  list<MatrixModuleRow>  $modules
     */
    public function __construct(
        public array $months,
        public array $modules,
    ) {}

    public function isEmpty(): bool
    {
        return $this->modules === [];
    }

    public function outcomeCount(): int
    {
        return array_sum(array_map(fn (MatrixModuleRow $m): int => count($m->outcomes), $this->modules));
    }

    /** Colour of a degree: 1–2 bad, 3 warn, 4–5 good. Always printed next to the number. */
    public static function degreeVariant(int $degree): ChipVariant
    {
        return match (true) {
            $degree <= 2 => ChipVariant::Bad,
            $degree === 3 => ChipVariant::Warn,
            default => ChipVariant::Good,
        };
    }
}
