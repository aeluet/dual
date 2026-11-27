<?php

namespace App\Domain\Imports\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum ImportRowResolution: string
{
    use HasTranslatedLabel;

    const LANG = 'imports.row_resolutions';

    case Update = 'update';
    case Discard = 'discard';
    case Link = 'link';
    case Match = 'match';
}
