<?php

namespace App\Domain\FollowUps\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum FollowUpStatus: string
{
    use HasTranslatedLabel;

    const LANG = 'follow_ups.statuses';

    case Open = 'open';
    case Closed = 'closed';
}
