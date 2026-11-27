<?php

namespace App\Policies;

use App\Domain\Placements\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Companies are shared by many placements (ADR-0017). The admin edits any company; a tutor
 * edits the name/territory only when EVERY placement of the company is tutored by them, so
 * a change never alters the file of another tutor. Otherwise they ask the admin.
 */
class CompanyPolicy
{
    public function update(User $user, Company $company): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if (! $user->isTutor()) {
            return false;
        }

        return $company->placements()->where('tutor_id', $user->id)->exists()
            && ! $company->placements()
                ->where(fn (Builder $q) => $q->whereNull('tutor_id')->orWhere('tutor_id', '!=', $user->id))
                ->exists();
    }
}
