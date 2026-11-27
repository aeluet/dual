<?php

namespace App\Domain\Imports\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum ImportRowStatus: string
{
    use HasTranslatedLabel;

    const LANG = 'imports.row_statuses';

    case Pending = 'pending';
    case Resolved = 'resolved';
    case Applied = 'applied';
    case Discarded = 'discarded';
    case Failed = 'failed';
}
