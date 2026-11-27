<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Notifications\CatalogChangedNotification;
use App\Domain\Identity\Enums\Role;
use App\Models\User;

/**
 * C-12: changes made by a TUTOR (not by an admin) are notified to the other tutors of the cycle and to the admins.
 */
final class NotifyCatalogChange
{
    /** @return int number of recipients */
    public function __invoke(Cycle $cycle, User $actor, string $change, int $count = 1): int
    {
        if ($actor->isAdmin() || ! $actor->isTutor()) {
            return 0;
        }

        $tutors = $cycle->tutors()->where('users.active', true)->whereKeyNot($actor->id)->get();
        $admins = User::query()->role(Role::Admin->value)->where('active', true)->whereKeyNot($actor->id)->get();

        $recipients = $tutors->merge($admins)->unique('id');

        foreach ($recipients as $user) {
            $user->notify(CatalogChangedNotification::for($cycle, $actor, $change, $count)->locale($user->locale ?: config('app.locale')));
        }

        return $recipients->count();
    }
}
