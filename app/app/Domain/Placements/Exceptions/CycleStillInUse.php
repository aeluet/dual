<?php

namespace App\Domain\Placements\Exceptions;

use DomainException;

/** RF-TUT-05: a tutor's cycle cannot be removed while they tutor placements of that cycle. */
final class CycleStillInUse extends DomainException
{
    public function __construct(public readonly int $placements)
    {
        parent::__construct("The tutor still has {$placements} placements of this cycle.");
    }
}
