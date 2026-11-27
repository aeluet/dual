<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlacementInstructor>
 */
class PlacementInstructorFactory extends Factory
{
    protected $model = PlacementInstructor::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'instructor_id' => Instructor::factory(),
            'from_date' => now()->toDateString(),
        ];
    }
}
