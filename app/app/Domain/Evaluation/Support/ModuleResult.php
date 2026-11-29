<?php

namespace App\Domain\Evaluation\Support;

use App\Domain\Shared\ValueObjects\Grade;

/** One module of the final grades table (ficha, "Azken notak / Notas finales"). */
final readonly class ModuleResult
{
    public function __construct(
        public Grade $outcomeGrade,        // (1) learning outcomes, 70 %
        public Grade $competencyAverage,   // (2) personal and social competencies, 30 %
        public Grade $companyGrade,        // (3) company grade of the module
        public Contribution $contribution, // weight of (3) in the module final grade (25 %, C-11)
    ) {}
}
