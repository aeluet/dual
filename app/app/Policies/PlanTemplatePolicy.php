<?php

namespace App\Policies;

use App\Domain\Planning\Models\PlanTemplate;
use App\Models\User;

/**
 * Plan templates (RF-PLA-06) are personal: only their owner, while a tutor, lists, applies or
 * deletes them. Admin has no templates (C-10).
 */
class PlanTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTutor();
    }

    public function create(User $user): bool
    {
        return $user->isTutor();
    }

    public function view(User $user, PlanTemplate $template): bool
    {
        return $user->isTutor() && $template->owner_id === $user->id;
    }

    public function use(User $user, PlanTemplate $template): bool
    {
        return $this->view($user, $template);
    }

    public function delete(User $user, PlanTemplate $template): bool
    {
        return $this->view($user, $template);
    }
}
