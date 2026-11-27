<?php

namespace App\Domain\Imports\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum ImportRunStatus: string
{
    use HasTranslatedLabel;

    const LANG = 'imports.run_statuses';

    case Uploaded = 'uploaded';
    case Parsing = 'parsing';
    case Parsed = 'parsed';
    case Applying = 'applying';
    case Applied = 'applied';
    case Failed = 'failed';
    case Discarded = 'discarded';
}
