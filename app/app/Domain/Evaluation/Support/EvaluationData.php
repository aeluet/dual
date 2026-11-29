<?php

namespace App\Domain\Evaluation\Support;

use App\Domain\Shared\ValueObjects\Grade;
use Carbon\CarbonImmutable;

/**
 * What the tutor typed in the evaluation form (RF-EVA-01…05), already parsed into value objects.
 * A null grade = not graded yet (a draft may be incomplete; completing it needs every grade).
 */
final readonly class EvaluationData
{
    /**
     * @param  array<int, Grade|null>  $outcomeGrades  plan_module_id => learning-outcome grade (RF-EVA-02)
     * @param  array<int, Grade|null>  $competencyGrades  evaluation_competency_id => grade (RF-EVA-03)
     */
    public function __construct(
        public array $outcomeGrades,
        public array $competencyGrades,
        public ?string $globalComment = null,
        public ?CarbonImmutable $evaluatedOn = null,
    ) {}
}
