<?php

namespace Database\Factories;

use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FollowUp>
 */
class FollowUpFactory extends Factory
{
    protected $model = FollowUp::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'sequence' => 1,
        ];
    }
}
