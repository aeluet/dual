<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Student;
use App\Domain\Shared\Normalizers\Dni;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'dni' => self::validDni(),
            'first_name' => fake()->firstName(),
            'last_name_1' => fake()->lastName(),
            'last_name_2' => fake()->optional(0.9)->lastName(),
            'sex' => fake()->randomElement(['M', 'H']),
            'email' => fake()->optional(0.5)->safeEmail(),
        ];
    }

    public static function validDni(): string
    {
        $body = str_pad((string) fake()->unique()->numberBetween(1, 99999999), 8, '0', STR_PAD_LEFT);

        return $body.Dni::controlLetter($body);
    }
}
