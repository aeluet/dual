<?php

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * The student access cannot be sent. $reasons are translation keys
 * (placements.missing.*, invitations.reasons.*).
 */
final class StudentAccessNotAllowed extends RuntimeException
{
    /** @param  list<string>  $reasons */
    public function __construct(public readonly array $reasons)
    {
        parent::__construct('Student access not allowed: '.implode(', ', $reasons));
    }
}
