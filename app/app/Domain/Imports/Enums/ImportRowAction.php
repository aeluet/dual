<?php

namespace App\Domain\Imports\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum ImportRowAction: string
{
    use HasTranslatedLabel;

    const LANG = 'imports.row_actions';

    case Create = 'create';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case Error = 'error';
    case Conflict = 'conflict';
    case PendingMatch = 'pending_match';
    case Deactivate = 'deactivate';
}
