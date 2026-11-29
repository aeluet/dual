<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Planning\Models\PlanTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanTemplate>
 */
class PlanTemplateFactory extends Factory
{
    protected $model = PlanTemplate::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'cycle_id' => Cycle::factory(),
            'name' => fake()->unique()->words(2, true),
            'payload' => [],
        ];
    }
}
