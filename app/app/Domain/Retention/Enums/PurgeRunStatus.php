<?php

namespace App\Domain\Retention\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum PurgeRunStatus: string
{
    use HasTranslatedLabel;

    const LANG = 'retention.run_statuses';

    case Running = 'running';
    case Finished = 'finished';
    case Failed = 'failed';
}
