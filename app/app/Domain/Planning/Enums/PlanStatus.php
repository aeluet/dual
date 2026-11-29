<?php

namespace App\Domain\Planning\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

/** Individual plan lifecycle: draft → active (E11). Activating completes the plan task. */
enum PlanStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'plan.statuses';

    case Draft = 'draft';
    case Active = 'active';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return $this === self::Active ? ChipVariant::Good : ChipVariant::Warn;
    }

    public function chipIcon(): string
    {
        return $this === self::Active ? 'check-circle' : 'clipboard';
    }
}
