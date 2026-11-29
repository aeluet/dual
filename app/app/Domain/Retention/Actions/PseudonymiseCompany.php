<?php

namespace App\Domain\Retention\Actions;

use App\Domain\Placements\Models\Company;
use Spatie\Activitylog\Models\Activity;

/**
 * C-7 (ADR-0023, pending DPO): a natural-person company (NIF/NIE as identifier) whose last
 * placement was purged keeps only its name; the identifier is replaced by a pseudonym and the
 * audit entries that hold the old one are deleted. Companies themselves are never deleted (RF-RET-04).
 *
 * Runs inside the caller's transaction. Query-builder updates: no observers, no new audit rows.
 * Returns false when nothing was done (legal person, still in use, already pseudonymised, or
 * config('dual.retention.natural_person_companies') = keep).
 */
final class PseudonymiseCompany
{
    public function __invoke(Company $company): bool
    {
        if (! self::enabled() || ! $company->is_natural_person || $company->pseudonymised_at !== null) {
            return false;
        }
        if ($company->placements()->exists()) {
            return false;
        }

        Company::query()->whereKey($company->id)->update([
            'cif' => self::pseudonym($company->id),
            'pseudonymised_at' => now(),
        ]);
        Activity::query()->where('subject_type', Company::class)->where('subject_id', $company->id)->delete();

        return true;
    }

    /** Unique, fits companies.cif (16), cannot be a valid CIF/NIF. */
    public static function pseudonym(int $companyId): string
    {
        return 'SEUD-'.$companyId;
    }

    public static function enabled(): bool
    {
        return config('dual.retention.natural_person_companies', 'pseudonymise') === 'pseudonymise';
    }
}
