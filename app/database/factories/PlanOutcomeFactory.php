<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanOutcome>
 */
class PlanOutcomeFactory extends Factory
{
    protected $model = PlanOutcome::class;

    public function definition(): array
    {
        return [
            'plan_module_id' => PlanModule::factory(),
            'learning_outcome_id' => null,
            'number_snapshot' => fake()->numberBetween(1, 99),
            'text_snapshot' => fake()->sentence(10),
            'position' => 0,
        ];
    }

    public function forOutcome(LearningOutcome $outcome): static
    {
        return $this->state(fn () => [
            'learning_outcome_id' => $outcome->id,
            'number_snapshot' => $outcome->number,
            'text_snapshot' => $outcome->text_eu,
        ]);
    }
}
