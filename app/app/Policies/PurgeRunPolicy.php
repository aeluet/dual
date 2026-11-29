<?php

namespace App\Policies;

use App\Models\User;

/**
 * RF-RET-03 (E15, ADR-0021): the retention screen (what will be purged and when, past runs).
 * Admin only. The purge itself is never started from the web: only `dual:purge` on the server.
 */
class PurgeRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
