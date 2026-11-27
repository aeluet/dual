<?php

namespace App\Domain\Catalog\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum CycleLevel: string
{
    use HasTranslatedLabel;

    const LANG = 'catalog.levels';

    case Cfgm = 'CFGM';
    case Cfgs = 'CFGS';
}
