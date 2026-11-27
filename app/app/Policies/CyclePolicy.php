<?php

namespace App\Policies;

use App\Domain\Catalog\Models\Cycle;
use App\Models\User;

/**
 * Cycles and their aliases (E2): only the admin creates, edits and adds aliases.
 * Tutors only see their own cycles (RF-CAT-04). Cycles are never deleted.
 */
class CyclePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTutor();
    }

    public function view(User $user, Cycle $cycle): bool
    {
        return ModulePolicy::canManageCycle($user, $cycle->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Cycle $cycle): bool
    {
        return $user->isAdmin();
    }

    /** Create/remove aliases, also from an import preview (RF-IMP-10). */
    public function manageAliases(User $user, ?Cycle $cycle = null): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Cycle $cycle): bool
    {
        return false;
    }
}
