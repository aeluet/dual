<?php

namespace App\Domain\Tasks\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

/**
 * Date-based state of a task (RF-TAR-05), always shown as icon + text + colour (UX-06).
 * Computed by TaskStateResolver, never stored.
 */
enum TaskState: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'tasks.state';

    case Overdue = 'overdue';
    case DueSoon = 'due_soon';
    case ThisWeek = 'this_week';
    case WithMargin = 'with_margin';
    case Done = 'done';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return match ($this) {
            self::Overdue => ChipVariant::Bad,
            self::DueSoon => ChipVariant::Warn,
            self::ThisWeek => ChipVariant::Navy,
            self::WithMargin => ChipVariant::Muted,
            self::Done => ChipVariant::Good,
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Overdue => 'exclamation',
            self::DueSoon => 'clock',
            self::ThisWeek => 'calendar',
            self::WithMargin => 'minus-circle',
            self::Done => 'check-circle',
        };
    }

    /** Sort weight: most urgent first. */
    public function urgency(): int
    {
        return match ($this) {
            self::Overdue => 0,
            self::DueSoon => 1,
            self::ThisWeek => 2,
            self::WithMargin => 3,
            self::Done => 4,
        };
    }
}
