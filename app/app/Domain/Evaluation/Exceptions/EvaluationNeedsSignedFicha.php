<?php

namespace App\Domain\Evaluation\Exceptions;

use DomainException;

/** RF-EVA-06: an evaluation is closed only once the ficha signed by instructor and tutor is uploaded. */
final class EvaluationNeedsSignedFicha extends DomainException
{
    public static function make(int $evaluationId): self
    {
        return new self("Evaluation {$evaluationId} cannot be closed without the signed ficha (signed_document_id).");
    }
}
