<?php

namespace App\Domain\Evaluation\Pdf;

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
 * E13 adds `fromEvaluation(Evaluation $e)` (placement → student/company/instructor in force/tutor,
 * module grades from evaluation_module_grades snapshots, competencies from evaluation_competency_grades).
 * `sample()` is the fictitious ficha of the S0-4 spike (/dev/pdf/evaluation-sample).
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
