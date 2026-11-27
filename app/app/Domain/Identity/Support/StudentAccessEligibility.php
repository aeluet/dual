<?php

namespace App\Domain\Identity\Support;

use App\Domain\Placements\Actions\IsComplete;
use App\Domain\Placements\Models\Placement;

/**
 * RF-AUT-03: "Send access" is only possible with a complete placement (§8.1) AND an email.
 * Returns the reasons as translation keys, in display order (empty = allowed):
 *   placements.missing.<key> (from IsComplete::missing) and invitations.reasons.no_email.
 */
final class StudentAccessEligibility
{
    public function __construct(private readonly IsComplete $isComplete) {}

    /** @return list<string> */
    public function reasons(Placement $placement): array
    {
        $placement->loadMissing('student');

        $reasons = array_map(fn (string $key): string => 'placements.missing.'.$key, $this->isComplete->missing($placement));

        if (blank($placement->student?->email)) {
            array_unshift($reasons, 'invitations.reasons.no_email');
        }

        return $reasons;
    }
}
