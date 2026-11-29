<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\Module;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanModule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanModule>
 */
class PlanModuleFactory extends Factory
{
    protected $model = PlanModule::class;

    public function definition(): array
    {
        return [
            'plan_id' => IndividualPlan::factory(),
            'module_id' => null,
            'module_number_snapshot' => fake()->numberBetween(1, 9999),
            'module_name_snapshot' => strtoupper(fake()->words(3, true)),
            'position' => 0,
        ];
    }

    public function forModule(Module $module): static
    {
        return $this->state(fn () => [
            'module_id' => $module->id,
            'module_number_snapshot' => $module->number,
            'module_name_snapshot' => $module->name,
        ]);
    }
}
