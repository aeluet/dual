<?php

namespace App\Domain\Catalog\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum AliasSource: string
{
    use HasTranslatedLabel;

    const LANG = 'catalog.alias_sources';

    case XlsmEs = 'xlsm_es';
    case XlsEu = 'xls_eu';
    case IeFile = 'ie_file';
}
