<?php

namespace App\Domain\FollowUps\Enums;

use App\Support\Enums\HasTranslatedLabel;

/** Who attended a follow-up besides the tutor (RF-SEG-02). */
enum FollowUpAttendee: string
{
    use HasTranslatedLabel;

    const LANG = 'follow_ups.attendees';

    case Student = 'student';
    case Instructor = 'instructor';
}
