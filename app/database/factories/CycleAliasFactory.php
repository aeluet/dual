<?php

namespace Database\Factories;

use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CycleAlias>
 */
class CycleAliasFactory extends Factory
{
    protected $model = CycleAlias::class;

    public function definition(): array
    {
        return [
            'cycle_id' => Cycle::factory(),
            'alias' => fake()->unique()->words(4, true),
            'source' => AliasSource::XlsmEs,
        ];
    }
}
