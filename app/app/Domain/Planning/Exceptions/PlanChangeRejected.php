<?php

namespace App\Domain\Planning\Exceptions;

use DomainException;

/**
 * A plan change the domain refuses. $reason is a key under lang/{eu,es}/plan.php "errors"
 * and $params its replacements (the UI translates it; the domain never does).
 */
final class PlanChangeRejected extends DomainException
{
    /**
     * @param  array<string, string|int>  $params
     */
    public function __construct(public readonly string $reason, public readonly array $params = [])
    {
        parent::__construct("Plan change rejected: {$reason}");
    }

    /** A module or IE that already has degrees in a follow-up cannot leave the plan. */
    public static function hasDegrees(string $label): self
    {
        return new self('has_degrees', ['item' => $label]);
    }

    /** E13: a module already graded in the final evaluation cannot leave the plan. */
    public static function inEvaluation(string $label): self
    {
        return new self('in_evaluation', ['item' => $label]);
    }

    /** Module/IE not in the placement's cycle (or inactive and not already in the plan). */
    public static function invalidSelection(): self
    {
        return new self('invalid_selection');
    }

    /** Templates/copies replace the whole content: not once a follow-up has graded the plan. */
    public static function alreadyGraded(): self
    {
        return new self('already_graded');
    }

    public static function otherCycle(): self
    {
        return new self('other_cycle');
    }

    public static function notActive(): self
    {
        return new self('not_active');
    }
}
