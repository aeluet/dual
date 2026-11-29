<?php

namespace App\Domain\Evaluation\Pdf;

use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Support\Contribution;
use App\Domain\Evaluation\Support\GradeCalculator;
use App\Domain\Evaluation\Support\GradingRules;
use App\Domain\Shared\ValueObjects\Grade;
use Carbon\CarbonImmutable;

/**
 * Everything the bilingual evaluation ficha prints (RF-EVA-01/07), already resolved: the view
 * `pdf.evaluation.ficha` only formats it. Grades are value objects (no floats in the view).
 *
 * `fromEvaluation()` (E13): placement → student / company / cycle / year, the instructor stored on the
 * evaluation (in force on its date) and its tutor; modules from evaluation_module_grades (snapshots,
 * plan order); competencies from evaluation_competency_grades in the ficha order; the stored
 * computed grades (§8.4). `sample()` is the fictitious ficha of the S0-4 spike (/dev/pdf/evaluation-sample).
 */
final readonly class EvaluationFicha
{
    /**
     * @param  array{full_name: string, phone: ?string, email: ?string}  $instructor
     * @param  array{full_name: string, phone: ?string, email: ?string}  $tutor
     * @param  list<array{competency: EvaluationCompetency, grade: ?Grade}>  $competencies
     * @param  list<array{number: ?int, name: string, outcome: ?Grade, company: ?Grade, contribution: ?Contribution}>  $modules
     */
    public function __construct(
        public string $cycleName,
        public string $cycleLevel,
        public string $academicYear,
        public string $studentFirstName,
        public string $studentLastNames,
        public string $studentDni,
        public string $companyName,
        public array $instructor,
        public array $tutor,
        public array $competencies,
        public ?Grade $competencyAverage,
        public array $modules,
        public GradingRules $rules,
        public ?string $globalComment = null,
        public ?CarbonImmutable $evaluatedOn = null,
        public bool $isSample = false,
    ) {}

    public static function fromEvaluation(Evaluation $evaluation, ?GradeCalculator $calculator = null): self
    {
        $calculator ??= app(GradeCalculator::class);
        $evaluation->loadMissing([
            'placement.student', 'placement.company', 'placement.cycle', 'placement.academicYear',
            'instructor', 'tutor', 'moduleGrades', 'competencyGrades',
        ]);
        $placement = $evaluation->placement;
        $student = $placement->student;

        $grades = $evaluation->competencyGrades->keyBy('evaluation_competency_id');
        $competencies = [];
        foreach (EvaluationCompetency::query()->ordered()->get() as $competency) {
            $competencies[] = ['competency' => $competency, 'grade' => $grades->get($competency->id)?->grade];
        }

        $modules = [];
        foreach ($evaluation->moduleGrades as $row) {
            $modules[] = [
                'number' => $row->module_number_snapshot,
                'name' => $row->module_name_snapshot,
                'outcome' => $row->outcome_grade,
                'company' => $row->company_grade,
                'contribution' => $row->module_contribution,
            ];
        }

        $instructor = $evaluation->instructor;
        $tutor = $evaluation->tutor;

        return new self(
            cycleName: $placement->cycle->name_eu,
            cycleLevel: $placement->cycle->level->value,
            academicYear: $placement->academicYear->code,
            studentFirstName: $student->first_name,
            studentLastNames: trim($student->last_name_1.' '.($student->last_name_2 ?? '')),
            studentDni: $student->dni,
            companyName: $placement->company !== null ? $placement->company->name : '',
            instructor: [
                'full_name' => $instructor !== null ? $instructor->full_name : '',
                'phone' => $instructor?->phone,
                'email' => $instructor?->email,
            ],
            tutor: [
                'full_name' => $tutor !== null ? $tutor->name : '',
                'phone' => (string) config('dual.centre.phone') ?: null,
                'email' => $tutor?->email,
            ],
            competencies: $competencies,
            competencyAverage: $evaluation->competency_avg,
            modules: $modules,
            rules: $calculator->rules(),
            globalComment: $evaluation->global_comment,
            evaluatedOn: $evaluation->evaluated_on,
        );
    }

    /** File name of the printable ficha, without personal data: ebaluazio-fitxa-<placement>.pdf */
    public static function fileName(Evaluation $evaluation): string
    {
        return 'ebaluazio-fitxa-'.$evaluation->placement_id.'.pdf';
    }

    /** Fictitious data (with ñ and accents on purpose) for the PDF spike. */
    public static function sample(?GradeCalculator $calculator = null): self
    {
        $calculator ??= app(GradeCalculator::class);
        $competencies = EvaluationCompetency::query()->ordered()->get();

        $sampleGrades = ['7', '8', '6', '9', '7']; // spec §8.4 example → average 7,4
        $rows = [];
        $grades = [];
        foreach ($competencies->values() as $i => $competency) {
            $grade = Grade::fromDecimal($sampleGrades[$i] ?? '5');
            $grades[] = $grade;
            $rows[] = ['competency' => $competency, 'grade' => $grade];
        }

        $outcomes = [
            612 => ['Ingurune zerbitzarian garapena', '8.0'],
            613 => ['Web aplikazioen hedapena', '6.5'],
            614 => ['Web interfazeen diseinua', '9.2'],
        ];
        $result = $calculator->evaluate(
            array_map(fn (array $m): Grade => Grade::fromDecimal($m[1]), $outcomes),
            $grades === [] ? [Grade::fromTenths(0)] : $grades,
        );

        $modules = [];
        foreach ($outcomes as $number => [$name]) {
            $module = $result->modules[$number];
            $modules[] = [
                'number' => $number,
                'name' => $name,
                'outcome' => $module->outcomeGrade,
                'company' => $module->companyGrade,
                'contribution' => $module->contribution,
            ];
        }

        return new self(
            cycleName: 'Web aplikazioen garapena',
            cycleLevel: 'CFGS',
            academicYear: '2026-27',
            studentFirstName: 'Iñaki',
            studentLastNames: 'Muñoz Ibáñez',
            studentDni: '00000000T',
            companyName: 'Ñabarra Ingeniería S. Coop.',
            instructor: ['full_name' => 'Jon Ibarra Zubiaurre', 'phone' => '600 000 000', 'email' => 'jon.ibarra@example.com'],
            tutor: ['full_name' => 'Miren Agirre Etxeberria', 'phone' => (string) config('dual.centre.phone'), 'email' => 'miren.agirre@example.com'],
            competencies: $rows,
            competencyAverage: $result->competencyAverage,
            modules: $modules,
            rules: $calculator->rules(),
            globalComment: 'Ikasleak oso jarrera ona izan du; ekimena eta talde-lana nabarmentzekoak dira. / Muy buena actitud: destacan la iniciativa y el trabajo en equipo (acentos: á é í ó ú ü ñ Ñ ¿? ¡!).',
            evaluatedOn: CarbonImmutable::create(2027, 5, 28),
            isSample: true,
        );
    }
}
