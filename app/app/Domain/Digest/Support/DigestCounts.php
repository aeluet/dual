<?php

namespace App\Domain\Digest\Support;

/**
 * E16 · RF-TAR-07: what the weekly digest tells a tutor. Numbers only (SEC-22): no student
 * names, no task details — the e-mail links to the app for the rest.
 *
 * The groups are disjoint by task type:
 *  - tasks: every pending task except follow-ups and the final evaluation (overdue / due this week);
 *  - follow-ups: pending follow-up tasks (overdue / due in the next N days);
 *  - evaluations: pending final-evaluation tasks overdue or due in the next N days.
 */
final readonly class DigestCounts
{
    public function __construct(
        public int $tasksOverdue = 0,
        public int $tasksThisWeek = 0,
        public int $followUpsOverdue = 0,
        public int $followUpsUpcoming = 0,
        public int $evaluationsPending = 0,
    ) {}

    public function total(): int
    {
        return $this->tasksOverdue + $this->tasksThisWeek + $this->followUpsOverdue
            + $this->followUpsUpcoming + $this->evaluationsPending;
    }

    public function isEmpty(): bool
    {
        return $this->total() === 0;
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return [
            'tasks_overdue' => $this->tasksOverdue,
            'tasks_this_week' => $this->tasksThisWeek,
            'follow_ups_overdue' => $this->followUpsOverdue,
            'follow_ups_upcoming' => $this->followUpsUpcoming,
            'evaluations_pending' => $this->evaluationsPending,
        ];
    }

    /** @param  array<string, int>  $counts */
    public static function fromArray(array $counts): self
    {
        return new self(
            tasksOverdue: (int) ($counts['tasks_overdue'] ?? 0),
            tasksThisWeek: (int) ($counts['tasks_this_week'] ?? 0),
            followUpsOverdue: (int) ($counts['follow_ups_overdue'] ?? 0),
            followUpsUpcoming: (int) ($counts['follow_ups_upcoming'] ?? 0),
            evaluationsPending: (int) ($counts['evaluations_pending'] ?? 0),
        );
    }
}
