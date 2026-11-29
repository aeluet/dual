<?php

namespace App\Policies;

use App\Domain\Documents\Models\Document;
use App\Domain\Documents\Support\DocumentVisibility;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * Spec §3 / RF-DOC-02: view = admin, own tutor, own student; upload/delete = admin, own tutor.
 * E13/E14 (ADR-0020):
 *  - generated student reports are hidden from the student, and a report with reflections is
 *    seen only by the current tutor (DocumentVisibility);
 *  - the signed ficha of a CLOSED evaluation cannot be deleted (RF-EVA-06).
 */
class DocumentPolicy
{
    public function viewAny(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user) || $placement->belongsToStudentUser($user);
    }

    public function view(User $user, Document $document): bool
    {
        $placement = $document->placement()->firstOrFail();

        return $this->viewAny($user, $placement) && DocumentVisibility::canSee($user, $placement, $document->type);
    }

    /** Also used for downloads (DocumentDownloadController, E8). */
    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document);
    }

    public function create(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user);
    }

    public function delete(User $user, Document $document): bool
    {
        $placement = $document->placement()->firstOrFail();

        if (Evaluation::query()->where('signed_document_id', $document->id)->where('status', EvaluationStatus::Closed->value)->exists()) {
            return false;
        }

        return ($user->isAdmin() || $placement->isTutoredBy($user)) && DocumentVisibility::canSee($user, $placement, $document->type);
    }
}
