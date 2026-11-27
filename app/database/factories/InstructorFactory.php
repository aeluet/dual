<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instructor>
 */
class InstructorFactory extends Factory
{
    protected $model = Instructor::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'first_name' => fake()->firstName(),
            'last_names' => fake()->lastName().' '.fake()->lastName(),
            'phone' => fake()->numerify('6########'),
            'email' => fake()->safeEmail(),
            'position' => fake()->optional()->jobTitle(),
        ];
    }
}
