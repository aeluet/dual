<?php

namespace App\Domain\FollowUps\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

enum FollowUpStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'follow_ups.statuses';

    case Open = 'open';
    case Closed = 'closed';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return $this === self::Closed ? ChipVariant::Good : ChipVariant::Navy;
    }

    public function chipIcon(): string
    {
        return $this === self::Closed ? 'check-circle' : 'clipboard';
    }
}
