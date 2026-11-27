<?php

namespace App\Domain\Placements\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum ContractType: string
{
    use HasTranslatedLabel;

    const LANG = 'placements.contract_types';

    case Beka = 'beka';
    case Kontratua = 'kontratua';
}
