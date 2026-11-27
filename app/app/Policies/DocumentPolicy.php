<?php

namespace App\Policies;

use App\Domain\Documents\Models\Document;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * Spec §3 / RF-DOC-02: view = admin, own tutor, own student; upload/delete = admin, own tutor.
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

        return $this->viewAny($user, $placement);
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

        return $user->isAdmin() || $placement->isTutoredBy($user);
    }
}
