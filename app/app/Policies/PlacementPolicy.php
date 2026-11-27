<?php

namespace App\Policies;

use App\Domain\Placements\Models\Placement;
use App\Models\User;

/**
 * Permission matrix, spec §3 (placements). "Own" = the user is the current tutor (ADR-08)
 * or, for students, the placement's student.
 *
 * Admin sees and edits administrative data but NOT tutoring content (C-10 proposal),
 * and does not send student access (C-14).
 */
class PlacementPolicy
{
    /** "Mis alumnos" list: admin (all) and tutor (own). Students never (RF-LST-04). */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTutor();
    }

    public function view(User $user, Placement $placement): bool
    {
        return $user->isAdmin()
            || $placement->isTutoredBy($user)
            || $placement->belongsToStudentUser($user);
    }

    /** Manual placement (Orokorra, RF-ALT-01). */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Edit student and placement data (company data: CompanyPolicy::update, ADR-0017). */
    public function update(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user);
    }

    /** Move the placement to another company: admin only (ADR-0017). */
    public function changeCompany(User $user, Placement $placement): bool
    {
        return $user->isAdmin();
    }

    public function updateModality(User $user, Placement $placement): bool
    {
        return $user->isAdmin();
    }

    public function assignTutor(User $user, ?Placement $placement = null): bool
    {
        return $user->isAdmin();
    }

    public function manageInstructor(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user);
    }

    public function updateStudentEmail(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user);
    }

    /** "Enviar acceso al alumno": tutor only (C-14). */
    public function sendInvitation(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    /** Plan, follow-ups, evaluation tabs: own tutor only (C-10). */
    public function viewTutoring(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    public function manageTutoring(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user);
    }

    /** Read-only plan for the student (RF-PLA-07). */
    public function viewPlan(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user) || $placement->belongsToStudentUser($user);
    }

    /** Student PDF report: admin (audited, C-10) and own tutor. */
    public function generateReport(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user);
    }

    public function viewHistory(User $user, Placement $placement): bool
    {
        return $user->isAdmin() || $placement->isTutoredBy($user);
    }

    /** Placements are never deleted by hand; the retention purge does it (RF-RET-02). */
    public function delete(User $user, Placement $placement): bool
    {
        return false;
    }
}
