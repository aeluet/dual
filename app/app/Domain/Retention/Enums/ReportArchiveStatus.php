<?php

namespace App\Domain\Retention\Enums;

use App\Support\Enums\HasTranslatedLabel;
use App\Support\Ui\Chippable;
use App\Support\Ui\ChipVariant;

enum ReportArchiveStatus: string implements Chippable
{
    use HasTranslatedLabel;

    const LANG = 'retention.archive_statuses';

    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';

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
        };
    }

    public function chipIcon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Ready => 'check-circle',
            self::Failed => 'exclamation',
        };
    }
}
