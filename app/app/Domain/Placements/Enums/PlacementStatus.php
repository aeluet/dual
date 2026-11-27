<?php

namespace App\Domain\Placements\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

/**
 * Placement lifecycle (RF-EXP-03, spec §8.3). Priority order lives in ComputeStatus (A-4).
 */
enum PlacementStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'placements.statuses';

    case PendingStart = 'pendiente_inicio';
    case PlanPending = 'plan_pendiente';
    case InProgress = 'en_curso';
    case EvaluationPending = 'evaluacion_pendiente';
    case Closed = 'cerrado';
    case Withdrawn = 'baja';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return match ($this) {
            self::Withdrawn => ChipVariant::Bad,
            self::Closed => ChipVariant::Good,
            self::EvaluationPending, self::PlanPending => ChipVariant::Warn,
            self::InProgress => ChipVariant::Navy,
            self::PendingStart => ChipVariant::Muted,
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Withdrawn => 'x-circle',
            self::Closed => 'check-circle',
            self::EvaluationPending => 'clipboard',
            self::PlanPending => 'exclamation',
            self::InProgress => 'play',
            self::PendingStart => 'clock',
        };
    }
}
