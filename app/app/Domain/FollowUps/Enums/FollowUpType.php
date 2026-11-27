<?php

namespace App\Domain\FollowUps\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum FollowUpType: string
{
    use HasTranslatedLabel;

    const LANG = 'follow_ups.types';

    case Presential = 'presential';
    case VideoCall = 'video_call';
    case Phone = 'phone';
    case Email = 'email';
}
