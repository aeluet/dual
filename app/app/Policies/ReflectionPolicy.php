<?php

namespace App\Policies;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Models\User;

/**
 * Monthly reflection, spec §3: admin — (C-10) · own tutor: read the submitted ones + comment ·
 * student: write their own, only while the month is open (RF-REF-03). Drafts are private to
 * the student. Nobody deletes a reflection (the retention purge does, RF-RET-02).
 */
class ReflectionPolicy
{
    /** The reflections list of a placement (file tab, RF-SEG-03 box). */
    public function viewAny(User $user, Placement $placement): bool
    {
        return $placement->isTutoredBy($user) || $placement->belongsToStudentUser($user);
    }

    public function view(User $user, StudentReflection $reflection): bool
    {
        $placement = $this->placementOf($reflection);

        return $placement->belongsToStudentUser($user)
            || ($reflection->isSubmitted() && $placement->isTutoredBy($user));
    }

    /** Write the reflection of $month (first save): own student, month open. */
    public function create(User $user, Placement $placement, string $month): bool
    {
        return $placement->belongsToStudentUser($user)
            && ReflectionMonths::isEditable($placement, $month);
    }

    /** Change a draft or a submitted reflection: own student, until the last day of the month. */
    public function update(User $user, StudentReflection $reflection): bool
    {
        $placement = $this->placementOf($reflection);

        return $placement->belongsToStudentUser($user)
            && ReflectionMonths::isEditable($placement, $reflection->month);
    }

    /** Tutor comment on a submitted reflection (RF-REF-03). */
    public function comment(User $user, StudentReflection $reflection): bool
    {
        return $reflection->isSubmitted() && $this->placementOf($reflection)->isTutoredBy($user);
    }

    public function delete(User $user, StudentReflection $reflection): bool
    {
        return false;
    }

    private function placementOf(StudentReflection $reflection): Placement
    {
        if ($reflection->relationLoaded('placement') && $reflection->placement !== null) {
            return $reflection->placement;
        }

        return $reflection->placement()->firstOrFail();
    }
}
