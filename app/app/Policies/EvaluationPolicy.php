<?php

namespace App\Policies;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * Final evaluation (spec §3 "Evaluación final"): the placement's current tutor only.
 * The admin does NOT see the evaluation on screen (C-10, spec proposal) — the evaluation
 * reaches the admin only inside the student report PDF (E14: PlacementPolicy::generateReport).
 * An admin who is also the tutor of the placement is allowed as its tutor. Students never.
 */
class EvaluationPolicy
{
    /** Open the evaluation screen of a placement (whether the evaluation exists yet or not). */
    public function viewAny(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    public function view(User $user, Evaluation $evaluation): bool
    {
        return $this->ownPlacement($user, $evaluation);
    }

    public function create(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    /** Grades and texts: draft or completed, never closed (RF-EVA-06). */
    public function update(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->status !== EvaluationStatus::Closed && $this->ownPlacement($user, $evaluation);
    }

    public function complete(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->status === EvaluationStatus::Draft && $this->ownPlacement($user, $evaluation);
    }

    /** Back to draft to correct a completed evaluation before it is signed. */
    public function reopen(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->status === EvaluationStatus::Completed && $this->ownPlacement($user, $evaluation);
    }

    /** Close with the signed ficha uploaded (the document itself is checked by the model). */
    public function close(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->status === EvaluationStatus::Completed && $this->ownPlacement($user, $evaluation);
    }

    /** RF-EVA-07: print the bilingual ficha to sign (any status). */
    public function downloadPdf(User $user, Evaluation $evaluation): bool
    {
        return $this->ownPlacement($user, $evaluation);
    }

    public function delete(User $user, Evaluation $evaluation): bool
    {
        return false;
    }

    private function ownPlacement(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->placement()->firstOrFail()->isTutoredBy($user);
    }
}
