<?php

namespace App\Policies;

use App\Domain\Placements\Models\Instructor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Instructors can be current in several placements (ADR-0017). The admin edits any of them;
 * a tutor corrects an instructor only when it is current in one of their placements and in
 * no placement of another tutor. Otherwise they create a new instructor and change it.
 */
class InstructorPolicy
{
    public function update(User $user, Instructor $instructor): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if (! $user->isTutor()) {
            return false;
        }

        $current = fn () => $instructor->assignments()->whereNull('to_date');

        return $current()->whereHas('placement', fn (Builder $q) => $q->where('tutor_id', $user->id))->exists()
            && ! $current()->whereHas('placement', fn (Builder $q) => $q->where(
                fn (Builder $w) => $w->whereNull('tutor_id')->orWhere('tutor_id', '!=', $user->id)
            ))->exists();
    }
}
