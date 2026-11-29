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
    // E12: the student asked to talk to the tutor in a monthly reflection (RF-REF-02).
    // sequence = month number (1-12); source = the StudentReflection. Closed by the tutor's comment.
    case ReflectionMeeting = 'reflection_meeting';
}
