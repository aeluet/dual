<?php

namespace App\Domain\Evaluation\Actions;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Exceptions\EvaluationIncomplete;
use App\Domain\Evaluation\Exceptions\EvaluationIsClosed;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Evaluation\Support\EvaluationData;
use App\Domain\Evaluation\Support\GradeCalculator;
use App\Domain\FollowUps\Actions\InstructorOnDate;
use App\Domain\Placements\Models\Placement;
use App\Domain\Shared\ValueObjects\Grade;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Saves the evaluation form (RF-EVA-01…05) as typed, then stores the computed values (§8.4,
 * RF-EVA-04) from GradeCalculator — never typed by hand:
 *   evaluations.competency_avg               when the 5 competencies are graded
 *   module_grades.company_grade / module_contribution   per module with its grade (+ the average)
 * Sheet 1 is filled from the placement: tutor = current tutor, instructor = the one in force on the
 * evaluation date (RF-INS-03; today while the date is empty).
 *
 * A draft may be incomplete (UX-03). A completed evaluation stays complete: saving it with a grade
 * removed is refused (EvaluationIncomplete); reopen it to draft first. Closed = never (RF-EVA-06).
 * Authorisation (EvaluationPolicy::update) and input validation are the caller's job.
 */
final class SaveEvaluation
{
    public function __construct(
        private readonly GradeCalculator $calculator,
        private readonly InstructorOnDate $instructorOnDate,
        private readonly SyncEvaluationRows $sync,
    ) {}

    public function __invoke(Evaluation $evaluation, EvaluationData $data): Evaluation
    {
        if ($evaluation->isClosed()) {
            throw EvaluationIsClosed::make($evaluation->id);
        }

        return DB::transaction(function () use ($evaluation, $data): Evaluation {
            /** @var Placement $placement */
            $placement = $evaluation->placement()->firstOrFail();
            ($this->sync)($evaluation, StartEvaluation::activePlan($placement));

            $competencies = EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->get();
            foreach ($competencies as $row) {
                if (array_key_exists($row->evaluation_competency_id, $data->competencyGrades)) {
                    $row->grade = $data->competencyGrades[$row->evaluation_competency_id];
                }
            }

            $grades = $competencies->map(fn (EvaluationCompetencyGrade $row): ?Grade => $row->grade);
            $average = $competencies->isNotEmpty() && $grades->every(fn (?Grade $g): bool => $g !== null)
                ? $this->calculator->competencyAverage($grades->filter()->values()->all())
                : null;

            $modules = EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->get();
            foreach ($modules as $row) {
                if (array_key_exists($row->plan_module_id, $data->outcomeGrades)) {
                    $row->outcome_grade = $data->outcomeGrades[$row->plan_module_id];
                }
                $result = $row->outcome_grade !== null && $average !== null
                    ? $this->calculator->module($row->outcome_grade, $average)
                    : null;
                $row->company_grade = $result?->companyGrade;
                $row->module_contribution = $result?->contribution;
            }

            $comment = $data->globalComment !== null ? trim($data->globalComment) : null;
            $evaluation->global_comment = $comment === '' ? null : $comment;
            $evaluation->evaluated_on = $data->evaluatedOn;
            $evaluation->competency_avg = $average;
            $evaluation->tutor_id = $placement->tutor_id;
            $evaluation->instructor_id = ($this->instructorOnDate)($placement, $data->evaluatedOn ?? CarbonImmutable::today());

            if ($evaluation->status === EvaluationStatus::Completed) {
                $missing = CompleteEvaluation::missingFor($evaluation, $modules, $competencies);
                if ($missing !== []) {
                    throw new EvaluationIncomplete($missing);
                }
            }

            foreach ($competencies as $row) {
                $row->save();
            }
            foreach ($modules as $row) {
                $row->save();
            }
            $evaluation->save();

            return $evaluation;
        });
    }
}
