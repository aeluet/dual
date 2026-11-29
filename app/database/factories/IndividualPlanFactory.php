<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\IndividualPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IndividualPlan>
 */
class IndividualPlanFactory extends Factory
{
    protected $model = IndividualPlan::class;

    public function definition(): array
    {
        return ['placement_id' => Placement::factory()];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => PlanStatus::Active, 'activated_at' => now()]);
    }
}
