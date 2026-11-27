<?php

namespace App\Domain\Placements\Support;

use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\Modality;
use Carbon\CarbonImmutable;

/**
 * Validated input of the manual placement form (RF-ALT-01). Same fields as the .xlsm.
 * Company: either an existing $companyId or a new $company (CIF + name + territory).
 */
final readonly class ManualPlacementData
{
    /**
     * @param  list<PeriodData>  $periods
     */
    public function __construct(
        public string $dni,
        public string $firstName,
        public string $lastName1,
        public ?string $lastName2,
        public ?string $sex,
        public ?string $email,
        public int $cycleId,
        public int $academicYearId,
        public Modality $modality,
        public ?ContractType $contractType,
        public ?int $companyId,
        public ?CompanyData $company,
        public ?CarbonImmutable $startsOn,
        public ?CarbonImmutable $endsOn,
        public array $periods = [],
        public ?int $tutorId = null,
    ) {}
}
