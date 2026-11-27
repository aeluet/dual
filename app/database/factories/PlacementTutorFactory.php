<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementTutor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlacementTutor>
 */
class PlacementTutorFactory extends Factory
{
    protected $model = PlacementTutor::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'user_id' => User::factory()->tutor(),
            'from_date' => now()->toDateString(),
        ];
    }
}
