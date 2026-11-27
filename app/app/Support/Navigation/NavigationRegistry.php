<?php

namespace App\Support\Navigation;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;

/**
 * Builds the main menu from config/navigation/*.php (one file per epic), filtered by role,
 * feature flag and ability. Same order for every screen (UX-02, SC 3.2.3).
 */
final class NavigationRegistry
{
    /**
     * @return list<array<string, mixed>>
     */
    public function entries(): array
    {
        /** @var array<string, list<array<string, mixed>>> $files */
        $files = config('navigation', []);

        $entries = [];
        foreach ($files as $items) {
            foreach ($items as $item) {
                $entries[] = $item;
            }
        }

        usort($entries, fn (array $a, array $b): int => [(int) ($a['order'] ?? 50), (string) $a['key']] <=> [(int) ($b['order'] ?? 50), (string) $b['key']]);

        return $entries;
    }

    /**
     * @return list<NavItem>
     */
    public function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $items = [];
        foreach ($this->entries() as $entry) {
            if (! $this->visible($entry, $user)) {
                continue;
            }

            $route = (string) $entry['route'];
            $patterns = (array) ($entry['active'] ?? $route);

            $items[] = new NavItem(
                key: (string) $entry['key'],
                url: route($route),
                label: (string) __((string) $entry['label']),
                icon: (string) ($entry['icon'] ?? 'dot'),
                active: Request::routeIs(...$patterns),
            );
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function visible(array $entry, User $user): bool
    {
        if (! Route::has((string) $entry['route'])) {
            return false;
        }

        if (isset($entry['feature']) && ! config('dual.features.'.$entry['feature'])) {
            return false;
        }

        /** @var list<string> $roles */
        $roles = (array) ($entry['roles'] ?? []);
        if ($roles !== [] && ! $user->hasAnyRole($roles)) {
            return false;
        }

        /** @var list<string> $hiddenFor an entry superseded by another one for these roles (e.g. admin + tutor) */
        $hiddenFor = (array) ($entry['hide_for_roles'] ?? []);
        if ($hiddenFor !== [] && $user->hasAnyRole($hiddenFor)) {
            return false;
        }

        return ! isset($entry['can']) || Gate::forUser($user)->allows((string) $entry['can']);
    }
}
