<?php

namespace App\Domain\Placements\Support;

use App\Domain\Placements\Contracts\NextTaskResolver;

/** Until E8 generates tasks: no next task for anyone. */
final class NullNextTaskResolver implements NextTaskResolver
{
    public function forPlacements(iterable $placements): array
    {
        return [];
    }
}
