<?php

namespace App\Domain\FollowUps\Support;

use App\Domain\FollowUps\Enums\FollowUpAttendee;
use App\Domain\FollowUps\Enums\FollowUpType;
use Carbon\CarbonImmutable;

/**
 * What the tutor writes in a follow-up (RF-SEG-02). Validated by the caller.
 * $extra holds the still-to-be-defined content of each follow-up (P-1) so it can grow
 * without a migration (keys from config('dual.follow_ups.extra_fields')).
 */
final readonly class FollowUpData
{
    /**
     * @param  list<FollowUpAttendee>  $attendees
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public ?CarbonImmutable $heldOn,
        public ?FollowUpType $type,
        public array $attendees = [],
        public ?string $observations = null,
        public ?string $incidents = null,
        public ?string $agreements = null,
        public bool $hasIncident = false,
        public array $extra = [],
    ) {}
}
