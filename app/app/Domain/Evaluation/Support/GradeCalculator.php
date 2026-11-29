<?php

namespace App\Domain\Evaluation\Support;

use App\Domain\Evaluation\Enums\ContributionMode;
use App\Domain\Shared\ValueObjects\Grade;
use InvalidArgumentException;

/**
 * Final evaluation grades (spec §8.4, RF-EVA-04), in integer tenths only:
 *
 *   avg      = intdiv(C1 + … + Cn, n)                         trunc1 of the competency average
 *   company  = intdiv(70 · IE + 30 · avg, 100)                trunc1
 *   contrib  = intdiv(25 · company, 100)       [truncate]     trunc1 (tenths)
 *            = intdiv(25 · company, 10)        [two_decimals] trunc2 (hundredths)   ← C-11
 *
 * Weights and the C-11 mode come from config('dual.grading') through GradingRules.
 * Resolvable from the container: app(GradeCalculator::class).
 */
final class GradeCalculator
{
    private readonly GradingRules $rules;

    public function __construct(?GradingRules $rules = null)
    {
        $this->rules = $rules ?? GradingRules::fromConfig();
    }

    public function rules(): GradingRules
    {
        return $this->rules;
    }

    /** @param  list<Grade>  $competencies  the 5 personal and social competencies */
    public function competencyAverage(array $competencies): Grade
    {
        if ($competencies === []) {
            throw new InvalidArgumentException('The competency average needs at least one grade.');
        }

        $sum = 0;
        foreach ($competencies as $grade) {
            $sum += $grade->tenths;
        }

        return Grade::fromTenths(intdiv($sum, count($competencies)));
    }

    public function companyGrade(Grade $outcomeGrade, Grade $competencyAverage): Grade
    {
        return Grade::fromTenths(intdiv(
            $this->rules->outcomesWeight * $outcomeGrade->tenths + $this->rules->competenciesWeight * $competencyAverage->tenths,
            100,
        ));
    }

    /** C-11: the only place where the contribution is truncated to one or two decimals. */
    public function contribution(Grade $companyGrade): Contribution
    {
        $weighted = $this->rules->moduleWeight * $companyGrade->tenths; // tenths × percent = thousandths·10

        return match ($this->rules->contributionMode) {
            ContributionMode::Truncate => new Contribution(intdiv($weighted, 100) * 10, 1),
            ContributionMode::TwoDecimals => new Contribution(intdiv($weighted, 10), 2),
        };
    }

    public function module(Grade $outcomeGrade, Grade $competencyAverage): ModuleResult
    {
        $company = $this->companyGrade($outcomeGrade, $competencyAverage);

        return new ModuleResult($outcomeGrade, $competencyAverage, $company, $this->contribution($company));
    }

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, Grade>  $outcomeGrades  learning-outcome grade per plan module (any key, e.g. plan_module_id)
     * @param  list<Grade>  $competencies
     * @return EvaluationResult<TKey>
     */
    public function evaluate(array $outcomeGrades, array $competencies): EvaluationResult
    {
        $average = $this->competencyAverage($competencies);

        $modules = [];
        foreach ($outcomeGrades as $key => $grade) {
            $modules[$key] = $this->module($grade, $average);
        }

        return new EvaluationResult($average, $modules);
    }
}
