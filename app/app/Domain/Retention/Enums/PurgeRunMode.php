<?php

namespace App\Domain\Retention\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum PurgeRunMode: string
{
    use HasTranslatedLabel;

    const LANG = 'retention.run_modes';

    case DryRun = 'dry_run';
    case Real = 'real';
}
