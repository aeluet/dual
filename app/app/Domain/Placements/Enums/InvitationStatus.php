<?php

namespace App\Domain\Placements\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

/**
 * Student access status shown on the placement (RF-AUT-05). Cached on placements.invitation_status (A-1).
 */
enum InvitationStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'placements.invitation_statuses';

    case None = 'none';
    case Sent = 'sent';
    case Expired = 'expired';
    case Active = 'active';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return match ($this) {
            self::Active => ChipVariant::Good,
            self::Expired => ChipVariant::Bad,
            self::Sent => ChipVariant::Navy,
            self::None => ChipVariant::Muted,
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Active => 'check-circle',
            self::Expired => 'x-circle',
            self::Sent => 'mail',
            self::None => 'minus-circle',
        };
    }
}
