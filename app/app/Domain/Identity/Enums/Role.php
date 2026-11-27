<?php

namespace App\Domain\Identity\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum Role: string
{
    use HasTranslatedLabel;

    const LANG = 'identity.roles';

    case Admin = 'admin';
    case Tutor = 'tutor';
    case Student = 'student';
}
