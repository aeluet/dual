<?php

namespace App\Domain\Planning\Support;

/**
 * RF-PLA-05: how many plan IE have been graded at least once in the follow-ups.
 * $percent is truncated (never rounded up: 2 of 3 = 66 %). $missing = plan_outcome ids.
 */
final readonly class Coverage
{
    /**
     * @param  list<int>  $missing
     */
    public function __construct(
        public int $total,
        public int $worked,
        public int $percent,
        public array $missing,
    ) {}

    public function isComplete(): bool
    {
        return $this->total > 0 && $this->missing === [];
    }

    /** Warn before the Jarraipena 3/3 while IE are still unworked (DEBERÍA). */
    public function needsWarning(bool $finalFollowUpClosed): bool
    {
        return ! $finalFollowUpClosed && $this->missing !== [];
    }
}
