<?php

namespace Database\Factories;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
use App\Domain\Planning\Models\PlanOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FollowUpOutcome>
 */
class FollowUpOutcomeFactory extends Factory
{
    protected $model = FollowUpOutcome::class;

    public function definition(): array
    {
        return [
            'follow_up_id' => FollowUp::factory(),
            'plan_outcome_id' => PlanOutcome::factory(),
            'degree' => fake()->numberBetween(1, 5),
        ];
    }
}
