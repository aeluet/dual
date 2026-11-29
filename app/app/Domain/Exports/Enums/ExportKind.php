<?php

namespace App\Domain\Exports\Enums;

use App\Support\Enums\HasTranslatedLabel;

/**
 * E16 · bulk Excel exports for the admin (ADR-0021).
 *  - placements: the "Mis alumnos" list with the filters in use (RF-LST-03);
 *  - tutor_workload: placements, statuses and pending tasks per tutor;
 *  - cycle_status: tasks, follow-ups and evaluations per cycle.
 */
enum ExportKind: string
{
    use HasTranslatedLabel;

    const LANG = 'exports.kinds';

    case Placements = 'placements';
    case TutorWorkload = 'tutor_workload';
    case CycleStatus = 'cycle_status';

    /** File name without personal data: <kind>-<timestamp>.xlsx */
    public function fileName(string $stamp): string
    {
        return match ($this) {
            self::Placements => 'ikasleak',
            self::TutorWorkload => 'tutoreen-karga',
            self::CycleStatus => 'zikloen-egoera',
        }.'-'.$stamp.'.xlsx';
    }
}
