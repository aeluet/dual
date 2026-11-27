<?php

namespace App\Domain\Tasks\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum TaskType: string
{
    use HasTranslatedLabel;

    const LANG = 'tasks.types';

    case Instructor = 'instructor';
    case Documents = 'documents';
    case Plan = 'plan';
    case FollowUp = 'follow_up';
    case Evaluation = 'evaluation';
    case Report = 'report';
    case SendAccess = 'send_access';
}
