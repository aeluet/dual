<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningOutcome>
 */
class LearningOutcomeFactory extends Factory
{
    protected $model = LearningOutcome::class;

    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'number' => fake()->unique()->numberBetween(1, 100000),
            'text_eu' => fake()->sentence(12),
            'active' => true,
        ];
    }
}
