<?php

namespace App\Domain\FollowUps\Actions;

use App\Domain\FollowUps\Enums\FollowUpAttendee;
use App\Domain\FollowUps\Exceptions\FollowUpIsClosed;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Support\FollowUpData;

/**
 * Saves what the tutor wrote in an open follow-up (RF-SEG-02) and stores the instructor in
 * force on its date (RF-INS-03). A closed follow-up must be reopened first (RF-SEG-05).
 * Authorisation (FollowUpPolicy::update) and validation are the caller's job.
 */
final class SaveFollowUp
{
    public function __construct(private readonly InstructorOnDate $instructorOnDate) {}

    public function __invoke(FollowUp $followUp, FollowUpData $data): FollowUp
    {
        if ($followUp->isClosed()) {
            throw FollowUpIsClosed::make($followUp->sequence);
        }

        $followUp->held_on = $data->heldOn;
        $followUp->type = $data->type;
        $followUp->attendees = array_values(array_unique(array_map(fn (FollowUpAttendee $a): string => $a->value, $data->attendees)));
        $followUp->observations = self::text($data->observations);
        $followUp->incidents = self::text($data->incidents);
        $followUp->agreements = self::text($data->agreements);
        $followUp->has_incident = $data->hasIncident;
        $followUp->instructor_id = $data->heldOn !== null
            ? ($this->instructorOnDate)($followUp->placement_id, $data->heldOn)
            : null;

        // P-1: keys sent are replaced (empty = removed); keys not sent are kept untouched.
        $extra = $followUp->extra ?? [];
        foreach ($data->extra as $key => $value) {
            $value = is_string($value) ? self::text($value) : $value;
            if ($value === null || $value === []) {
                unset($extra[$key]);
            } else {
                $extra[$key] = $value;
            }
        }
        $followUp->extra = $extra === [] ? null : $extra;

        $followUp->save();

        return $followUp;
    }

    private static function text(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
