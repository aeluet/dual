<?php

namespace App\Policies;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Models\User;

/**
 * Same rules as modules (RF-CAT-04): a tutor only sees and edits the IE of their cycles.
 */
class LearningOutcomePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTutor();
    }

    public function view(User $user, LearningOutcome $outcome): bool
    {
        return ModulePolicy::canManageCycle($user, $this->cycleId($outcome));
    }

    public function create(User $user, Module $module): bool
    {
        return ModulePolicy::canManageCycle($user, $module->cycle_id);
    }

    public function update(User $user, LearningOutcome $outcome): bool
    {
        return ModulePolicy::canManageCycle($user, $this->cycleId($outcome));
    }

    public function delete(User $user, LearningOutcome $outcome): bool
    {
        return false;
    }

    private function cycleId(LearningOutcome $outcome): int
    {
        return (int) Module::query()->whereKey($outcome->module_id)->value('cycle_id');
    }
}
