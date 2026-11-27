<?php

namespace App\Domain\FollowUps\Exceptions;

use DomainException;

/** A closed follow-up cannot be edited until its tutor reopens it (RF-SEG-05). */
final class FollowUpIsClosed extends DomainException
{
    public static function make(int $sequence): self
    {
        return new self("Follow-up {$sequence} is closed: reopen it before editing.");
    }
}
