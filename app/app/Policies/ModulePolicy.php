<?php

namespace App\Policies;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\Module;
use App\Models\User;

/**
 * Catalogue (spec §3, RF-CAT-03/04): admin all cycles; tutor only their cycles (tutor_cycles).
 * Modules are never deleted, only deactivated (RF-CAT-02).
 */
class ModulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTutor();
    }

    public function view(User $user, Module $module): bool
    {
        return $this->canManageCycle($user, $module->cycle_id);
    }

    public function create(User $user, ?Cycle $cycle = null): bool
    {
        return $user->isAdmin() || ($cycle !== null && $this->canManageCycle($user, $cycle->id));
    }

    public function update(User $user, Module $module): bool
    {
        return $this->canManageCycle($user, $module->cycle_id);
    }

    /** Import the IE Excel of a cycle (RF-CAT-01). */
    public function import(User $user, ?Cycle $cycle = null): bool
    {
        return $this->create($user, $cycle);
    }

    public function delete(User $user, Module $module): bool
    {
        return false;
    }

    public static function canManageCycle(User $user, int $cycleId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTutor() && $user->cycles()->whereKey($cycleId)->exists();
    }
}
