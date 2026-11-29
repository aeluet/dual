<?php

namespace App\Domain\Reflections\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

/**
 * State of a month's reflection (RF-REF-01/03, RF-DSH-02). Computed by ReflectionMonths::state(),
 * never stored. Always shown as icon + text + colour (UX-06).
 */
enum ReflectionState: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'reflections.states';

    case Submitted = 'submitted';
    case Draft = 'draft';
    case Pending = 'pending';
    case Missed = 'missed';
    case Upcoming = 'upcoming';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return match ($this) {
            self::Submitted => ChipVariant::Good,
            self::Draft => ChipVariant::Warn,
            self::Pending => ChipVariant::Navy,
            self::Missed => ChipVariant::Bad,
            self::Upcoming => ChipVariant::Muted,
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Submitted => 'check-circle',
            self::Draft => 'clock',
            self::Pending => 'clipboard',
            self::Missed => 'exclamation',
            self::Upcoming => 'minus-circle',
        };
    }
}
