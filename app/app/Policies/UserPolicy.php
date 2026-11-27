<?php

namespace App\Policies;

use App\Models\User;

/**
 * Staff management (RF-AUT-01): only admins invite admins and tutors and change roles.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->is($model);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function invite(User $user, User $model): bool
    {
        return $user->isAdmin() && ! $model->active;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
