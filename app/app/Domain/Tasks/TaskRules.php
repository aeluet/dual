<?php

namespace App\Domain\Tasks;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Support\TaskBlueprint;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Deadline rules for the initial tasks of a placement (RF-TAR-01/02/03), read from
 * config('dual.tasks') (deadlines pending decision P-2). Pure: no database access.
 *
 *  - relative rules: ['from' => 'start'|'end', 'days' => int]
 *  - follow-ups: ['strategy' => 'evenly_spaced', 'count' => 3] → spread at equal intervals
 *    strictly between start and end (start + span·i/(n+1)), RF-TAR-03.
 *  - plan: only while config('dual.features.planning') is on (A-3).
 *  - report and send_access have no key in config/dual.php yet: the defaults below apply
 *    (report = end date; send_access reminder = one week before the start).
 */
final class TaskRules
{
    /** Defaults for rules not present in config/dual.php. */
    private const DEFAULTS = [
        'send_access' => ['from' => 'start', 'days' => -7],
        'report' => ['from' => 'end', 'days' => 0],
    ];

    /** @var array<string, array<string, mixed>> */
    private readonly array $rules;

    private readonly bool $planning;

    /**
     * @param  array<string, array<string, mixed>>|null  $rules
     */
    public function __construct(?array $rules = null, ?bool $planning = null)
    {
        /** @var array<string, array<string, mixed>> $configured */
        $configured = $rules ?? (array) config('dual.tasks', []);
        $this->rules = $configured + self::DEFAULTS;
        $this->planning = $planning ?? (bool) config('dual.features.planning', false);
    }

    /**
     * The tasks every complete placement must have, in display order.
     *
     * @return list<TaskBlueprint>
     */
    public function blueprints(CarbonImmutable $startsOn, CarbonImmutable $endsOn): array
    {
        $startsOn = $startsOn->startOfDay();
        $endsOn = $endsOn->startOfDay();

        $blueprints = [];

        foreach ([TaskType::SendAccess, TaskType::Documents, TaskType::Instructor] as $type) {
            $blueprints[] = $this->relative($type, $startsOn, $endsOn);
        }

        if ($this->planning) {
            $blueprints[] = $this->relative(TaskType::Plan, $startsOn, $endsOn);
        }

        foreach ($this->followUpDates($startsOn, $endsOn) as $i => $dueOn) {
            $blueprints[] = new TaskBlueprint(TaskType::FollowUp, $dueOn, $i + 1);
        }

        $blueprints[] = $this->relative(TaskType::Evaluation, $startsOn, $endsOn);
        $blueprints[] = $this->relative(TaskType::Report, $startsOn, $endsOn);

        return array_values(array_filter($blueprints));
    }

    private function relative(TaskType $type, CarbonImmutable $startsOn, CarbonImmutable $endsOn): ?TaskBlueprint
    {
        $rule = $this->rules[$type->value] ?? null;
        if ($rule === null) {
            return null;
        }

        $anchor = match ($rule['from'] ?? null) {
            'start' => $startsOn,
            'end' => $endsOn,
            default => throw new InvalidArgumentException("Unknown task rule anchor for {$type->value}."),
        };

        return new TaskBlueprint($type, $anchor->addDays((int) ($rule['days'] ?? 0)));
    }

    /** @return list<CarbonImmutable> */
    private function followUpDates(CarbonImmutable $startsOn, CarbonImmutable $endsOn): array
    {
        $rule = $this->rules['follow_ups'] ?? ['strategy' => 'evenly_spaced', 'count' => FollowUp::COUNT];

        if (($rule['strategy'] ?? 'evenly_spaced') !== 'evenly_spaced') {
            throw new InvalidArgumentException('Unknown follow-up strategy.');
        }

        $count = max(0, (int) ($rule['count'] ?? FollowUp::COUNT));
        $span = max(0, (int) $startsOn->diffInDays($endsOn, false));

        $dates = [];
        for ($i = 1; $i <= $count; $i++) {
            $dates[] = $startsOn->addDays(intdiv($span * $i, $count + 1));
        }

        return $dates;
    }
}
