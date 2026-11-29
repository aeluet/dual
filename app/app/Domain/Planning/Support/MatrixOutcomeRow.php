<?php

namespace App\Domain\Planning\Support;

/**
 * Matrix row: a plan IE (snapshots, Basque only). $degrees has one entry per matrix month
 * ('Y-m' => 1..5, or null when the IE was not graded that month).
 */
final readonly class MatrixOutcomeRow
{
    /**
     * @param  array<string, int|null>  $degrees
     * @param  list<MatrixActivityRow>  $activities
     */
    public function __construct(
        public int $planOutcomeId,
        public int $number,
        public string $text,
        public array $degrees,
        public ?int $latestDegree,
        public array $activities,
    ) {}
}
