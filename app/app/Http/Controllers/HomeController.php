<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Start page. E10 replaces the view with the role dashboards.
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
