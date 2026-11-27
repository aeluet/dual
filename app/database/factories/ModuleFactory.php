<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    protected $model = Module::class;

    public function definition(): array
    {
        return [
            'cycle_id' => Cycle::factory(),
            'number' => fake()->unique()->numberBetween(1, 100000),
            'name' => strtoupper(fake()->words(4, true)),
            'active' => true,
        ];
    }
}
