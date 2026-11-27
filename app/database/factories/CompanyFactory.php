<?php

namespace Database\Factories;

use App\Domain\Placements\Models\Company;
use App\Domain\Shared\Normalizers\Cif;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'cif' => self::validCif(),
            'name' => fake()->company().' S.L.',
            'territory' => 'Gipuzkoa',
        ];
    }

    public static function validCif(): string
    {
        $digits = str_pad((string) fake()->unique()->numberBetween(1, 9999999), 7, '0', STR_PAD_LEFT);

        return 'B'.$digits.Cif::controlDigit($digits);
    }
}
