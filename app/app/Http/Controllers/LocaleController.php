<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Persistent language selector (UX-11): stored in the session and on the user.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(config('dual.locales'))],
        ]);

        $request->session()->put('locale', $validated['locale']);

        $user = $request->user();
        if ($user !== null) {
            $user->forceFill(['locale' => $validated['locale']])->save();
        }

        return redirect()->back(fallback: route('home'));
    }
}
