<?php

namespace App\Domain\Imports\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum ImportKind: string
{
    use HasTranslatedLabel;

    const LANG = 'imports.kinds';

    case Placements = 'placements';
    case Calendar = 'calendar';
    case Outcomes = 'outcomes';
}
