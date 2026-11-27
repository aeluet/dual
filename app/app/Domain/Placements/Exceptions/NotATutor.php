<?php

namespace App\Domain\Placements\Exceptions;

use DomainException;

/** Only users with the tutor role can tutor a placement (ADR-08). */
final class NotATutor extends DomainException
{
    public static function user(int $userId): self
    {
        return new self("User {$userId} does not have the tutor role.");
    }
}
