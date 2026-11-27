<?php

namespace Database\Factories;

use App\Domain\Catalog\Enums\CycleLevel;
use App\Domain\Catalog\Models\Cycle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cycle>
 */
class CycleFactory extends Factory
{
    protected $model = Cycle::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')).fake()->unique()->numberBetween(10, 99999),
            'name_eu' => ucfirst(fake()->words(3, true)),
            'level' => fake()->randomElement(CycleLevel::cases()),
            'active' => true,
        ];
    }
}
