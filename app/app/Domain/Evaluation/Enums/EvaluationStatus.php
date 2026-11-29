<?php

namespace App\Domain\Evaluation\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

/**
 * RF-EVA-06: Borrador → Completada → Cerrada (signed PDF uploaded). A closed evaluation is final.
 * A completed one can go back to draft to correct it before closing.
 */
enum EvaluationStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'evaluation.statuses';

    case Draft = 'draft';
    case Completed = 'completed';
    case Closed = 'closed';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => $next === self::Completed,
            self::Completed => $next === self::Draft || $next === self::Closed,
            self::Closed => false,
        };
    }

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return match ($this) {
            self::Draft => ChipVariant::Muted,
            self::Completed => ChipVariant::Navy,
            self::Closed => ChipVariant::Good,
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Draft => 'document',
            self::Completed => 'clipboard',
            self::Closed => 'check-circle',
        };
    }
}
