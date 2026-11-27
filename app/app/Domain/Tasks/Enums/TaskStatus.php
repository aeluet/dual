<?php

namespace App\Domain\Tasks\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum TaskStatus: string
{
    use HasTranslatedLabel;

    const LANG = 'tasks.statuses';

    case Pending = 'pending';
    case Done = 'done';
    case Cancelled = 'cancelled';
}
