<?php

namespace App\Domain\Planning\Support;

/** Matrix row group: a plan module (snapshots, Basque only). */
final readonly class MatrixModuleRow
{
    /**
     * @param  list<MatrixOutcomeRow>  $outcomes
     */
    public function __construct(
        public int $planModuleId,
        public int $number,
        public string $name,
        public array $outcomes,
    ) {}
}
