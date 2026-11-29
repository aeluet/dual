<?php

namespace Database\Factories;

use App\Domain\Evaluation\Models\EvaluationCompetency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Prefer EvaluationCompetencySeeder (the real 5 competencies) in tests; this is for edge cases.
 *
 * @extends Factory<EvaluationCompetency>
 */
class EvaluationCompetencyFactory extends Factory
{
    protected $model = EvaluationCompetency::class;

    public function definition(): array
    {
        $position = fake()->unique()->numberBetween(6, 250);

        return [
            'position' => $position,
            'key' => 'competency_'.$position,
            'name_eu' => 'Gaitasuna '.$position,
            'name_es' => 'Competencia '.$position,
            'descriptors' => [
                ['min' => 0, 'max' => 4, 'eu' => 'Gutxi', 'es' => 'Poco'],
                ['min' => 5, 'max' => 10, 'eu' => 'Asko', 'es' => 'Mucho'],
            ],
            'active' => true,
        ];
    }
}
