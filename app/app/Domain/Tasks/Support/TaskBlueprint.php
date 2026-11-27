<?php

namespace App\Domain\Tasks\Support;

use App\Domain\Tasks\Enums\TaskType;
use Carbon\CarbonImmutable;

/**
 * A task that TaskRules says a placement must have, with its rule-based due date.
 */
final readonly class TaskBlueprint
{
    public function __construct(
        public TaskType $type,
        public CarbonImmutable $dueOn,
        public ?int $sequence = null,
    ) {}

    public function key(): string
    {
        return $this->type->value.'#'.($this->sequence ?? 0);
    }
}
