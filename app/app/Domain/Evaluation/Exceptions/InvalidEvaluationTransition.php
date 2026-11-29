<?php

namespace App\Domain\Evaluation\Exceptions;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use DomainException;

/** RF-EVA-06: only draft → completed → closed (and completed → draft) are allowed. */
final class InvalidEvaluationTransition extends DomainException
{
    public static function make(EvaluationStatus $from, EvaluationStatus $to): self
    {
        return new self("An evaluation cannot go from {$from->value} to {$to->value}.");
    }
}
