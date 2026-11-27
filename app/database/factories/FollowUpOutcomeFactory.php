<?php

namespace Database\Factories;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Models\FollowUpOutcome;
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
            'plan_outcome_id' => fake()->numberBetween(1, 1000),
            'degree' => fake()->numberBetween(1, 5),
        ];
    }
}
