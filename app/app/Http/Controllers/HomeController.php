<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Start page (E10): one dashboard block per role of the user (RF-DSH-01..03), see views/home.blade.php.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $roles = array_values(array_filter(Role::cases(), fn (Role $role): bool => $user->hasRole($role->value)));

        return view('home', ['user' => $user, 'roles' => $roles]);
    }
}
