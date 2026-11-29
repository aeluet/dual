<?php

namespace App\Domain\Evaluation\Exceptions;

use DomainException;

/** RF-EVA-06: a closed evaluation (signed ficha uploaded) is never edited again. */
final class EvaluationIsClosed extends DomainException
{
    public static function make(int $evaluationId): self
    {
        return new self("Evaluation {$evaluationId} is closed and cannot be edited.");
    }
}
