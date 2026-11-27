<?php

namespace App\Domain\Placements\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum PlacementSource: string
{
    use HasTranslatedLabel;

    const LANG = 'placements.sources';

    case Import = 'import';
    case Manual = 'manual';
}
