<?php

namespace App\Policies;

use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Models\User;
use App\Policies\ModulePolicy as CatalogRules;

/**
 * Imports (spec §3): placements and calendar = admin only.
 * Outcomes (IE catalogue) = admin, or tutor for their own cycles.
 */
class ImportRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ImportRun $run): bool
    {
        return $user->isAdmin() || $this->ownOutcomesRun($user, $run);
    }

    public function create(User $user, ImportKind $kind = ImportKind::Placements): bool
    {
        if ($kind === ImportKind::Outcomes) {
            return $user->isAdmin() || $user->isTutor();
        }

        return $user->isAdmin();
    }

    public function apply(User $user, ImportRun $run): bool
    {
        return $this->view($user, $run);
    }

    public function discard(User $user, ImportRun $run): bool
    {
        return $this->view($user, $run);
    }

    public function delete(User $user, ImportRun $run): bool
    {
        return false;
    }

    private function ownOutcomesRun(User $user, ImportRun $run): bool
    {
        return $run->kind === ImportKind::Outcomes
            && $run->user_id === $user->id
            && $run->cycle_id !== null
            && CatalogRules::canManageCycle($user, $run->cycle_id);
    }
}
