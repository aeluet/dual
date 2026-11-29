<?php

namespace Tests\Support;

use App\Domain\Evaluation\Actions\SaveEvaluation;
use App\Domain\Evaluation\Actions\StartEvaluation;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Evaluation\Support\EvaluationData;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementInstructor;
use App\Domain\Shared\ValueObjects\Grade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\EvaluationCompetencySeeder;

/**
 * E13 test helpers: a placement with an active plan (2 modules × 2 IE, Tests\Support\Planning),
 * an instructor, the 5 competencies, and evaluations built through the real domain actions.
 */
final class Evaluating
{
    /** @return array{0: User, 1: Placement} */
    public static function setup(string $start = '2026-09-01', string $end = '2027-02-28'): array
    {
        (new EvaluationCompetencySeeder)->run();
        ['cycle' => $cycle] = Planning::catalogue(2, 2);
        $tutor = Planning::tutorOf($cycle);
        $placement = Planning::placement($tutor, $cycle, $start, $end);
        Planning::plan($placement, $tutor);

        $instructor = Instructor::factory()->create(['company_id' => $placement->company_id, 'first_name' => 'Jon', 'last_names' => 'Ibarra Zubiaurre']);
        PlacementInstructor::factory()->create(['placement_id' => $placement->id, 'instructor_id' => $instructor->id, 'from_date' => $start, 'to_date' => null]);

        return [$tutor, $placement->refresh()];
    }

    public static function start(Placement $placement, User $tutor): Evaluation
    {
        return app(StartEvaluation::class)($placement, $tutor);
    }

    /**
     * Spec §8.4 example: IE = 8,0 (and 6,5 for the second module); competencies 7, 8, 6, 9, 7.
     *
     * @param  list<string>|null  $outcomes
     * @param  list<string|null>|null  $competencies
     */
    public static function fill(Evaluation $evaluation, ?array $outcomes = null, ?array $competencies = null, ?string $comment = 'Oso ondo / Muy bien', ?string $date = '2027-02-20'): Evaluation
    {
        $outcomes ??= ['8.0', '6.5'];
        $competencies ??= ['7', '8', '6', '9', '7'];

        $outcomeGrades = [];
        foreach (EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->get()->values() as $i => $row) {
            $outcomeGrades[$row->plan_module_id] = isset($outcomes[$i]) ? Grade::fromDecimal($outcomes[$i]) : null;
        }
        $competencyGrades = [];
        foreach (EvaluationCompetency::query()->ordered()->get()->values() as $i => $competency) {
            $value = $competencies[$i] ?? null;
            $competencyGrades[$competency->id] = $value !== null ? Grade::fromDecimal($value) : null;
        }

        return app(SaveEvaluation::class)($evaluation, new EvaluationData(
            $outcomeGrades,
            $competencyGrades,
            $comment,
            $date !== null ? CarbonImmutable::parse($date) : null,
        ));
    }
}
