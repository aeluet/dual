<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * The only place where roles change (RF-ROL-03). Every change goes to the security log (SEC-21).
 */
final class SyncRoles
{
    /**
     * @param  list<Role>  $roles
     */
    public function __invoke(User $user, array $roles): void
    {
        $names = array_map(static fn (Role $role): string => $role->value, $roles);

        foreach ($names as $name) {
            RoleModel::findOrCreate($name, 'web');
        }

        $before = $user->getRoleNames()->sort()->values()->all();
        $user->syncRoles($names);
        $after = $user->getRoleNames()->sort()->values()->all();

        if ($before !== $after) {
            SecurityLog::event('role_changed', ['user_id' => $user->id, 'from' => $before, 'to' => $after]);
        }
    }
}
