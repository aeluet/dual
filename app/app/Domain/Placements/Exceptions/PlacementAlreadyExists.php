<?php

namespace App\Domain\Placements\Exceptions;

use DomainException;

/** §8.2 "one student, one company": the student already has a placement in that academic year. */
final class PlacementAlreadyExists extends DomainException
{
    public function __construct(public readonly int $placementId)
    {
        parent::__construct("The student already has placement {$placementId} in this academic year.");
    }
}
