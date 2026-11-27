<?php

namespace App\Domain\Evaluation\Enums;

/**
 * C-11: how the 25 % contribution of the company grade to the module grade is kept.
 * Chosen in ONE place: config('dual.grading.contribution_mode'), read by GradingRules.
 */
enum ContributionMode: string
{
    /** trunc1(0,25 · nota): 1,95 → 1,9 (spec §8.4, default until the centre decides). */
    case Truncate = 'truncate';

    /** Two decimals, still truncated at the second one: 1,95 → 1,95; 1,725 → 1,72. */
    case TwoDecimals = 'two_decimals';

    public function decimals(): int
    {
        return $this === self::Truncate ? 1 : 2;
    }
}
