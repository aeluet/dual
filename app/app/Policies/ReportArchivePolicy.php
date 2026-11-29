<?php

namespace App\Policies;

use App\Domain\Retention\Models\ReportArchive;
use App\Models\User;

/**
 * RF-INF-03 (E15, ADR-0022): the ZIP of the reports of a cycle/year is an admin tool. Tutors and
 * students never see it. A ZIP is downloadable only while ready and not expired.
 */
class ReportArchivePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function download(User $user, ReportArchive $archive): bool
    {
        return $user->isAdmin() && $archive->isDownloadable();
    }
}
