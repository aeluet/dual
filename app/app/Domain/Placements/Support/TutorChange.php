<?php

namespace App\Domain\Placements\Support;

/**
 * Result of AssignTutor: who had the placement before and who has it now.
 */
final readonly class TutorChange
{
    public function __construct(
        public int $placementId,
        public ?int $previousTutorId,
        public int $newTutorId,
        public bool $changed,
        public int $movedTasks = 0,
    ) {}
}
