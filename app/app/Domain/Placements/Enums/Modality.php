<?php

namespace App\Domain\Placements\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum Modality: string
{
    use HasTranslatedLabel;

    const LANG = 'placements.modalities';

    case Orokorra = 'orokorra';
    case Intentsiboa = 'intentsiboa';
}
