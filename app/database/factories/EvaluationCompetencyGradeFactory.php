<?php

namespace Database\Factories;

use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Shared\ValueObjects\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationCompetencyGrade>
 */
class EvaluationCompetencyGradeFactory extends Factory
{
    protected $model = EvaluationCompetencyGrade::class;

    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'evaluation_competency_id' => EvaluationCompetency::factory(),
            'grade' => Grade::fromTenths(fake()->numberBetween(0, 100)),
        ];
    }
}
