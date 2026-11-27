<?php

namespace App\Domain\Documents\Enums;

use App\Support\Enums\HasTranslatedLabel;

enum DocumentType: string
{
    use HasTranslatedLabel;

    const LANG = 'documents.types';

    case Contract = 'contract';
    case StudentCommitment = 'student_commitment';
    case Calendar = 'calendar';
    case EnrolmentProtocol = 'enrolment_protocol';
    case SignedPlan = 'signed_plan';
    case SignedEvaluation = 'signed_evaluation';
    case Other = 'other';
}
