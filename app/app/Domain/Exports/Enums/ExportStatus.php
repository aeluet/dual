<?php

namespace App\Domain\Exports\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

enum ExportStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'exports.statuses';

    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';
    case Expired = 'expired';

    public function chipLabel(): string
    {
        return $this->label();
    }

    public function chipVariant(): ChipVariant
    {
        return match ($this) {
            self::Pending => ChipVariant::Navy,
            self::Ready => ChipVariant::Good,
            self::Failed => ChipVariant::Bad,
            self::Expired => ChipVariant::Muted,
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Ready => 'check-circle',
            self::Failed => 'x-circle',
            self::Expired => 'minus-circle',
        };
    }
}
