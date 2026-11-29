<?php

namespace App\Domain\Reports\Actions;

use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reports\Support\StudentReport;
use App\Domain\Tasks\Enums\TaskType;
use App\Domain\Tasks\Support\TaskLabel;
use Carbon\CarbonImmutable;

/**
 * Gathers the content of the student PDF report (RF-INF-01): cover, plan matrix, the 3
 * follow-ups, the evaluation when completed or closed, and — only if $withReflections — the
 * SUBMITTED monthly reflections (drafts never leave the student). Who may ask for reflections is
 * decided by the caller (GenerateStudentReport, ADR-0020); this action only reads.
 */
final class BuildStudentReport
{
    public function __construct(private readonly MatrixBuilder $matrices) {}

    public function __invoke(Placement $placement, bool $withReflections): StudentReport
    {
        $placement->loadMissing(['student', 'cycle', 'academicYear', 'company', 'tutor', 'currentInstructorAssignment.instructor']);

        $plan = IndividualPlan::query()->where('placement_id', $placement->id)->first();
        $matrix = $plan !== null ? $this->matrices->forPlan($plan->setRelation('placement', $placement)) : null;

        $followUps = [];
        $stored = FollowUp::query()->where('placement_id', $placement->id)->get()->keyBy('sequence');
        for ($n = 1; $n <= FollowUp::COUNT; $n++) {
            /** @var FollowUp|null $followUp */
            $followUp = $stored->get($n);
            $followUps[] = [
                'label' => TaskLabel::for(TaskType::FollowUp, $n),
                'status' => $followUp !== null ? $followUp->status->label() : (string) __('reports.pdf.not_started'),
                'held_on' => $followUp?->held_on?->format('Y/m/d'),
                'type' => $followUp?->type?->label(),
                'observations' => $followUp?->observations,
                'agreements' => $followUp?->agreements,
                'has_incident' => $followUp !== null && $followUp->has_incident,
                'incidents' => $followUp?->incidents,
            ];
        }

        $evaluation = Evaluation::query()->where('placement_id', $placement->id)->first();
        $printable = $evaluation !== null && $evaluation->status !== EvaluationStatus::Draft;

        $reflections = null;
        if ($withReflections) {
            $reflections = [];
            $rows = StudentReflection::query()->where('placement_id', $placement->id)->whereNotNull('submitted_at')->orderBy('month')->get();
            foreach ($rows as $reflection) {
                $answers = [];
                foreach (StudentReflection::QUESTIONS as $question) {
                    $answers[$question] = $reflection->answer($question);
                }
                $reflections[] = [
                    'month' => $reflection->monthLabel(),
                    'rating' => $reflection->rating,
                    'answers' => $answers,
                    'tutor_comment' => $reflection->tutor_comment,
                ];
            }
        }

        $instructor = $placement->currentInstructorAssignment?->instructor;

        return new StudentReport(
            cover: [
                'student' => $placement->student->full_name,
                'cycle' => $placement->cycle->name_eu,
                'cycle_code' => $placement->cycle->code,
                'year' => $placement->academicYear->code,
                'company' => $placement->company?->name,
                'modality' => $placement->modality->label(),
                'starts_on' => $placement->starts_on?->format('Y/m/d'),
                'ends_on' => $placement->ends_on?->format('Y/m/d'),
                'tutor' => $placement->tutor?->name,
                'instructor' => $instructor?->full_name,
                'status' => $placement->status->label(),
            ],
            matrix: $matrix,
            planStatus: $plan?->status->label(),
            followUps: $followUps,
            evaluation: $printable ? EvaluationFicha::fromEvaluation($evaluation) : null,
            evaluationStatus: $evaluation?->status->label(),
            reflections: $reflections,
            generatedAt: CarbonImmutable::now(),
        );
    }
}
