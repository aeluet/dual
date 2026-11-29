<?php

namespace App\Domain\Reflections\Exceptions;

use DomainException;

/** The month is closed (after its last day), not open yet, or outside the placement (RF-REF-03). */
final class ReflectionNotEditable extends DomainException
{
    public static function make(string $month): self
    {
        return new self("The reflection of {$month} can no longer be edited.");
    }

    public static function incomplete(): self
    {
        return new self('A reflection needs every answer and a rating before it is submitted.');
    }
}
