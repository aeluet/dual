<?php

namespace App\Policies;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Models\User;

/**
 * Spec §3: admin all; tutor the students of their placements; student themself (read only).
 */
class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTutor();
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->isAdmin() || $this->tutors($user, $student)) {
            return true;
        }

        return $user->isStudent() && $student->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isAdmin() || $this->tutors($user, $student);
    }

    /** Search by exact DNI (RF-LST-02): admin only. */
    public function searchByDni(User $user): bool
    {
        return $user->isAdmin();
    }

    /** SEC-28 (E15, ADR-0024): export all the data of a student (rights of access). Admin only. */
    public function export(User $user, Student $student): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Student $student): bool
    {
        return false;
    }

    private function tutors(User $user, Student $student): bool
    {
        return $user->isTutor()
            && Placement::query()->where('student_id', $student->id)->where('tutor_id', $user->id)->exists();
    }
}
