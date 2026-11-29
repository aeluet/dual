<?php

namespace App\Domain\Evaluation\Exceptions;

use DomainException;

/** RF-EVA-02 / RF-PLA-03: the modules graded are those of the ACTIVE individual plan. */
final class EvaluationNeedsActivePlan extends DomainException
{
    public static function make(int $placementId): self
    {
        return new self("Placement {$placementId} has no active individual plan to evaluate.");
    }
}
