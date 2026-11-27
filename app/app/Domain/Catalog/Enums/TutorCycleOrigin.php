<?php

namespace App\Domain\Catalog\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum TutorCycleOrigin: string
{
    use HasTranslatedLabel;

    const LANG = 'catalog.tutor_cycle_origins';

    case Auto = 'auto';
    case Manual = 'manual';
}
