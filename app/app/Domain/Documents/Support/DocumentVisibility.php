<?php

namespace App\Domain\Documents\Support;

use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * Which document types of a placement a user may NOT see, on top of DocumentPolicy::viewAny
 * (ADR-0020, C-10):
 *  - student reports (E14) hold the follow-ups and the evaluation, which the student does not see
 *    on screen (spec §3): never shown to the student;
 *  - a report with the monthly reflections: only the current tutor (not the admin, not the student),
 *    because the admin does not see the reflections (C-10).
 * Used by DocumentPolicy (view/download/delete) and the documents panel (list).
 */
final class DocumentVisibility
{
    /** @return list<DocumentType> */
    public static function hiddenTypes(User $user, Placement $placement): array
    {
        if ($placement->isTutoredBy($user)) {
            return [];
        }
        if ($user->isAdmin()) {
            return [DocumentType::ReportWithReflections];
        }

        return [DocumentType::Report, DocumentType::ReportWithReflections];
    }

    public static function canSee(User $user, Placement $placement, DocumentType $type): bool
    {
        return ! in_array($type, self::hiddenTypes($user, $placement), true);
    }
}
