<?php

namespace Database\Factories;

use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Schema;

/**
 * Only the typed grade: company_grade / module_contribution come from GradeCalculator.
 *
 * plan_module_id: once E11 is merged (App\Domain\Planning\Models\PlanModule + plan_modules with
 * the FK of M8) a real plan module is created; before that, a free id (no FK yet).
 *
 * @extends Factory<EvaluationModuleGrade>
 */
class EvaluationModuleGradeFactory extends Factory
{
    protected $model = EvaluationModuleGrade::class;

    private const PLAN_MODULE = 'App\\Domain\\Planning\\Models\\PlanModule';

    public function definition(): array
    {
        $number = fake()->numberBetween(1, 9999);

        return [
            'evaluation_id' => Evaluation::factory(),
            'plan_module_id' => function (): mixed {
                if (class_exists(self::PLAN_MODULE) && Schema::hasTable('plan_modules')) {
                    return call_user_func([self::PLAN_MODULE, 'factory']);
                }

                return fake()->unique()->numberBetween(1, 1_000_000);
            },
            'module_number_snapshot' => $number,
            'module_name_snapshot' => 'MODULUA '.$number,
            'position' => 0,
            'outcome_grade' => null,
        ];
    }
}
