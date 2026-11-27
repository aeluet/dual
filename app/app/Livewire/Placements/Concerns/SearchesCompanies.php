<?php

namespace App\Livewire\Placements\Concerns;

use App\Domain\Placements\Models\Company;
use App\Domain\Shared\Normalizers\Cif;
use App\Domain\Shared\Normalizers\CompanyName;
use Illuminate\Database\Eloquent\Collection;

/**
 * Company look-up by CIF or name (RF-ALT-04): choosing an existing company fills in its data,
 * so it is never typed twice (SC 3.3.7). The results (name + CIF of every company) are only
 * computed in render() for users who may choose a company (ADR-0017): protected, so the
 * client cannot call it.
 */
trait SearchesCompanies
{
    public string $companySearch = '';

    /** @return Collection<int, Company> */
    protected function companyResults(): Collection
    {
        $term = trim($this->companySearch);
        if (mb_strlen($term) < 2) {
            return new Collection;
        }

        $cif = Cif::normalize($term);
        $name = CompanyName::normalize($term);
        $like = fn (string $v): string => '%'.addcslashes($v, '\\%_').'%';

        return Company::query()
            ->where(function ($q) use ($cif, $name, $like): void {
                $q->where('cif', 'like', $like($cif));
                if ($name !== '') {
                    $q->orWhere('name_normalized', 'like', $like($name));
                }
            })
            ->orderByRaw('case when cif = ? then 0 else 1 end', [$cif])
            ->orderBy('name')
            ->limit(8)
            ->get();
    }
}
