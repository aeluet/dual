<?php

namespace App\Domain\Evaluation\Support;

use App\Domain\Evaluation\Enums\ContributionMode;
use InvalidArgumentException;

/**
 * The fixed grading weights (spec §6.3, §8.4) and the C-11 contribution mode.
 * config('dual.grading') is read here and nowhere else.
 */
final readonly class GradingRules
{
    public function __construct(
        public int $outcomesWeight,
        public int $competenciesWeight,
        public int $moduleWeight,
        public ContributionMode $contributionMode = ContributionMode::Truncate,
    ) {
        foreach ([$outcomesWeight, $competenciesWeight, $moduleWeight] as $weight) {
            if ($weight < 0 || $weight > 100) {
                throw new InvalidArgumentException("A grading weight is a percentage 0–100 (got {$weight}).");
            }
        }
        if ($outcomesWeight + $competenciesWeight !== 100) {
            throw new InvalidArgumentException('outcomes_weight + competencies_weight must be 100.');
        }
    }

    public static function fromConfig(): self
    {
        /** @var array{outcomes_weight?: int|string, competencies_weight?: int|string, module_weight?: int|string, contribution_mode?: string} $grading */
        $grading = (array) config('dual.grading', []);

        $mode = ContributionMode::tryFrom((string) ($grading['contribution_mode'] ?? ContributionMode::Truncate->value))
            ?? throw new InvalidArgumentException('dual.grading.contribution_mode must be "truncate" or "two_decimals".');

        return new self(
            (int) ($grading['outcomes_weight'] ?? 70),
            (int) ($grading['competencies_weight'] ?? 30),
            (int) ($grading['module_weight'] ?? 25),
            $mode,
        );
    }
}
