<?php

namespace App\Domain\Evaluation\Support;

use App\Domain\Shared\ValueObjects\Grade;

/**
 * @template TKey of array-key
 */
final readonly class EvaluationResult
{
    /**
     * @param  array<TKey, ModuleResult>  $modules  same keys as the outcome grades given to evaluate()
     */
    public function __construct(
        public Grade $competencyAverage,
        public array $modules,
    ) {}
}
