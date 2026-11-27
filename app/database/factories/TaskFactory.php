<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Placement;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'type' => TaskType::Instructor,
            'due_on' => now()->addDays(7)->toDateString(),
            'due_on_overridden' => false,
        ];
    }
}
