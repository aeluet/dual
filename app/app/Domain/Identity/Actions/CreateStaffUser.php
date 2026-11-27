<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use App\Support\Logging\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates an inactive admin/tutor account without password (A-1). Activation comes via InviteUser.
 */
final class CreateStaffUser
{
    /**
     * @param  list<Role>  $roles
     */
    public function __invoke(string $name, string $email, array $roles, User $creator): User
    {
        $user = DB::transaction(function () use ($name, $email, $roles): User {
            $user = new User(['name' => $name, 'email' => Str::lower($email), 'locale' => config('app.locale')]);
            $user->active = false;
            $user->save();

            app(SyncRoles::class)($user, $roles);

            return $user;
        });

        SecurityLog::event('staff_created', ['user_id' => $user->id, 'creator_id' => $creator->id]);

        return $user;
    }
}
