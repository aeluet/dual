<?php

namespace App\Domain\Placements\Contracts;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Support\NullNextTaskResolver;
use Illuminate\Container\Attributes\Bind;

/**
 * INTEGRATION POINT (E8): the "Próxima tarea" column of the "Mis alumnos" list (RF-LST-01).
 * E5 ships a null implementation that shows "—". E8 replaces the #[Bind] target with its
 * own resolver (one query for the whole page: no N+1).
 */
#[Bind(NullNextTaskResolver::class)]
interface NextTaskResolver
{
    /**
     * @param  iterable<Placement>  $placements  the rows of the current page
     * @return array<int, string> placement id => label of its next pending task (missing = "—")
     */
    public function forPlacements(iterable $placements): array;
}
