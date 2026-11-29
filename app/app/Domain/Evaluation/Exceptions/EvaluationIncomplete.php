<?php

namespace App\Domain\Evaluation\Exceptions;

use DomainException;

/**
 * An evaluation is completed only with every module and competency graded, the date and the
 * global appreciation (RF-EVA-02…05). $missing = keys under lang/{eu,es}/evaluation.php "missing".
 */
final class EvaluationIncomplete extends DomainException
{
    /** @param list<string> $missing */
    public function __construct(public readonly array $missing)
    {
        parent::__construct('The evaluation is incomplete: '.implode(', ', $missing));
    }
}
