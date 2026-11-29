<?php

namespace Database\Factories;

use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanActivity>
 */
class PlanActivityFactory extends Factory
{
    protected $model = PlanActivity::class;

    public function definition(): array
    {
        return [
            'plan_outcome_id' => PlanOutcome::factory(),
            'description' => fake()->sentence(6),
            'planned_from' => null,
            'planned_to' => null,
            'position' => 0,
        ];
    }
}
