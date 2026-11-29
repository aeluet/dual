<?php

namespace App\Policies;

use App\Domain\Exports\Models\DataExport;
use App\Models\User;

/**
 * E16 (ADR-0021): bulk exports are an admin tool. Each admin sees and downloads only the exports
 * they requested, while the file is ready and not expired.
 */
class DataExportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function download(User $user, DataExport $export): bool
    {
        return $user->isAdmin() && $export->user_id === $user->id && $export->isDownloadable();
    }
}
