<?php

namespace App\Domain\Reports\Support;

use App\Domain\Evaluation\Pdf\EvaluationFicha;
use App\Domain\Planning\Support\PlanMatrix;
use Carbon\CarbonImmutable;

/**
 * Everything the student PDF report prints (RF-INF-01), already resolved: the view
 * `pdf.reports.student` only formats it. Built by BuildStudentReport; no Eloquent in the view.
 *
 *  cover        placement data (student, cycle, year, company, modality, dates, tutor, instructor)
 *  matrix       the plan matrix (null without a plan)
 *  followUps    the 3 follow-ups, summarised
 *  evaluation   the ficha data, only when the evaluation is completed or closed
 *  reflections  the submitted monthly reflections, only when asked for and allowed (ADR-0020)
 */
final readonly class StudentReport
{
    /**
     * @param  array{student: string, cycle: string, cycle_code: string, year: string, company: ?string, modality: string, starts_on: ?string, ends_on: ?string, tutor: ?string, instructor: ?string, status: string}  $cover
     * @param  list<array{label: string, status: string, held_on: ?string, type: ?string, observations: ?string, agreements: ?string, has_incident: bool, incidents: ?string}>  $followUps
     * @param  list<array{month: string, rating: ?int, answers: array<string, string>, tutor_comment: ?string}>|null  $reflections
     */
    public function __construct(
        public array $cover,
        public ?PlanMatrix $matrix,
        public ?string $planStatus,
        public array $followUps,
        public ?EvaluationFicha $evaluation,
        public ?string $evaluationStatus,
        public ?array $reflections,
        public CarbonImmutable $generatedAt,
    ) {}

    public function includesReflections(): bool
    {
        return $this->reflections !== null;
    }
}
