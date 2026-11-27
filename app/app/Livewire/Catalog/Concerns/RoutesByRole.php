<?php

namespace App\Livewire\Catalog\Concerns;

use App\Models\User;

/**
 * Catalogue screens exist under /admin (all cycles) and /tutor (own cycles). Admins (also admin+tutor)
 * always use the admin area; the policies decide what each one may do.
 */
trait RoutesByRole
{
    protected function currentUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    protected function areaRoute(string $name, array $parameters = []): string
    {
        $area = $this->currentUser()->isAdmin() ? 'admin' : 'tutor';

        return route($area.'.'.$name, $parameters);
    }
}
