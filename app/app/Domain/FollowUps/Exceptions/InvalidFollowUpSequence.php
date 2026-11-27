<?php

namespace App\Domain\FollowUps\Exceptions;

use App\Domain\FollowUps\Models\FollowUp;
use DomainException;

/** A placement has exactly 3 follow-ups (RF-SEG-01): there is no 4th one. */
final class InvalidFollowUpSequence extends DomainException
{
    public static function make(int $sequence): self
    {
        return new self('A follow-up sequence must be between 1 and '.FollowUp::COUNT.", got {$sequence}.");
    }
}
