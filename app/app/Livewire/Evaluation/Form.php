<?php

namespace App\Livewire\Evaluation;

use App\Domain\Documents\Actions\StoreDocument;
use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Exceptions\InvalidDocumentFile;
use App\Domain\Documents\Models\Document;
use App\Domain\Documents\Support\DocumentFileInspector;
use App\Domain\Evaluation\Actions\CloseEvaluation;
use App\Domain\Evaluation\Actions\CompleteEvaluation;
use App\Domain\Evaluation\Actions\ReopenEvaluation;
use App\Domain\Evaluation\Actions\SaveEvaluation;
use App\Domain\Evaluation\Actions\StartEvaluation;
use App\Domain\Evaluation\Exceptions\EvaluationIncomplete;
use App\Domain\Evaluation\Exceptions\EvaluationNeedsActivePlan;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Evaluation\Models\EvaluationCompetency;
use App\Domain\Evaluation\Models\EvaluationCompetencyGrade;
use App\Domain\Evaluation\Models\EvaluationModuleGrade;
use App\Domain\Evaluation\Support\EvaluationData;
use App\Domain\Evaluation\Support\GradeCalculator;
use App\Domain\FollowUps\Actions\InstructorOnDate;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Support\MatrixMonth;
use App\Domain\Planning\Support\PlanMatrix;
use App\Domain\Shared\ValueObjects\Grade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * "Evaluación" tab of the placement file (E13, RF-EVA-01…08), behind features.evaluation:
 *
 *   <livewire:evaluation.form :placement="$placement" />
 *
 * Own tutor only (EvaluationPolicy; C-10: the admin never sees it on screen). In sections, with
 * a draft (UX-03): sheet 1 read only from the placement (instructor in force on the date), one
 * grade 0–10 per module of the ACTIVE plan with the 0·3·5·8·10 scale, the 5 competencies with
 * their bilingual bands, the live calculation (GradeCalculator, §8.4), global appreciation and
 * date, and the follow-up degrees per IE as a reference (RF-EVA-08, MatrixBuilder).
 * Draft → completed → closed (with the signed ficha uploaded, confirmed in a dialog, UX-04).
 * Single column below `sm`: usable at 320 px (UX-07).
 */
class Form extends Component
{
    use WithFileUploads {
        _startUpload as private livewireStartUpload;
    }

    /** One decimal at most: 0–10 (comma or dot), as typed in the ficha. */
    private const GRADE_PATTERN = '/^(10([.,]0?)?|\d([.,]\d?)?)$/';

    #[Locked]
    public int $placementId;

    /** @var array<int|string, string> plan_module_id => grade as typed */
    public array $outcomes = [];

    /** @var array<int|string, string> evaluation_competency_id => grade as typed */
    public array $competencies = [];

    public string $global_comment = '';

    public string $evaluated_on = '';

    /** @var TemporaryUploadedFile|null the signed ficha (closing) */
    public $signed = null;

    public function mount(Placement $placement): void
    {
        $this->authorize('viewAny', [Evaluation::class, $placement]);
        $this->placementId = $placement->id;
        $evaluation = $this->evaluation();
        if ($evaluation !== null) {
            $this->authorize('view', $evaluation);
            $this->fillFrom($evaluation);
        }
    }

    /**
     * B6: only the tutor who may close it gets a signed temporary-upload URL.
     *
     * @param  string  $name
     * @param  array<int, array<string, mixed>>  $fileInfo
     * @param  bool  $isMultiple
     */
    public function _startUpload($name, $fileInfo, $isMultiple): void
    {
        $this->authorize('close', $this->evaluationOrFail());
        $this->livewireStartUpload($name, $fileInfo, $isMultiple);
    }

    public function updatingSigned(mixed $value): void
    {
        if ($value !== null) {
            $this->authorize('close', $this->evaluationOrFail());
        }
    }

    public function start(StartEvaluation $start): void
    {
        $placement = $this->placement();
        $this->authorize('create', [Evaluation::class, $placement]);
        /** @var User $user */
        $user = auth()->user();

        try {
            $evaluation = $start($placement, $user);
        } catch (EvaluationNeedsActivePlan) {
            $this->addError('evaluation', (string) __('evaluation.form.needs_plan'));

            return;
        }

        $this->fillFrom($evaluation);
        $this->dispatch('announce', message: __('evaluation.form.started'), level: 'success');
    }

    /** UX-03: save the draft as it is (grades may be missing). */
    public function save(SaveEvaluation $save): void
    {
        $evaluation = $this->evaluationOrFail();
        $this->authorize('update', $evaluation);
        $this->validate($this->rules(false), [], $this->validationAttributes());

        try {
            $save($evaluation, $this->data());
        } catch (EvaluationIncomplete $e) {
            $this->incomplete($e);

            return;
        }

        $this->dispatch('announce', message: __('evaluation.form.saved'), level: 'success');
    }

    /** Saves and completes (every grade, the appreciation and the date are required). */
    public function complete(SaveEvaluation $save, CompleteEvaluation $complete): void
    {
        $evaluation = $this->evaluationOrFail();
        $this->authorize('complete', $evaluation);
        $this->validate($this->rules(true), [], $this->validationAttributes());

        /** @var User $user */
        $user = auth()->user();
        try {
            DB::transaction(function () use ($save, $complete, $evaluation, $user): void {
                $complete($save($evaluation, $this->data()), $user);
            });
        } catch (EvaluationIncomplete $e) {
            $this->incomplete($e);

            return;
        }

        $this->dispatch('announce', message: __('evaluation.form.completed'), level: 'success');
    }

    public function reopen(ReopenEvaluation $reopen): void
    {
        $evaluation = $this->evaluationOrFail();
        $this->authorize('reopen', $evaluation);
        /** @var User $user */
        $user = auth()->user();

        $reopen($evaluation, $user);
        $this->dispatch('announce', message: __('evaluation.form.reopened'), level: 'success');
    }

    /** UX-04: closing is final; ask first (the dialog holds the signed-ficha upload). */
    public function askClose(): void
    {
        $this->authorize('close', $this->evaluationOrFail());
        $this->resetValidation('signed');
        $this->dispatch('dialog-open', id: 'close-evaluation');
    }

    public function close(StoreDocument $store, CloseEvaluation $close): void
    {
        $evaluation = $this->evaluationOrFail();
        $this->authorize('close', $evaluation);
        $placement = $this->placement();
        $this->authorize('create', [Document::class, $placement]);

        $extensions = implode(',', app(DocumentFileInspector::class)->allowedExtensions());
        $this->validate(
            ['signed' => ['required', 'file', 'max:'.(int) config('dual.documents.max_kb', 10240), 'extensions:'.$extensions, 'mimes:'.$extensions]],
            [],
            ['signed' => (string) __('evaluation.form.signed_file')],
        );

        /** @var UploadedFile $file */
        $file = $this->signed;
        /** @var User $user */
        $user = auth()->user();

        try {
            $document = $store($placement, DocumentType::SignedEvaluation, $file, $user);
        } catch (InvalidDocumentFile $e) {
            $this->addError('signed', (string) __($e->messageKey()));

            return;
        }
        $close($evaluation, $document, $user);

        $this->reset('signed');
        $this->dispatch('dialog-close', id: 'close-evaluation');
        $this->dispatch('announce', message: __('evaluation.form.closed'), level: 'success');
        $this->dispatch('documents-changed', placementId: $placement->id);
    }

    /** @return array<string, mixed> */
    protected function rules(bool $completing): array
    {
        $grade = [$completing ? 'required' : 'nullable', 'string', 'regex:'.self::GRADE_PATTERN];

        return [
            'outcomes' => ['array'],
            'outcomes.*' => $grade,
            'competencies' => ['array'],
            'competencies.*' => $grade,
            'global_comment' => [$completing ? 'required' : 'nullable', 'string', 'max:'.(int) config('dual.follow_ups.text_max', 5000)],
            'evaluated_on' => [$completing ? 'required' : 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attributes = [
            'global_comment' => (string) __('evaluation.form.global_comment'),
            'evaluated_on' => (string) __('evaluation.form.evaluated_on'),
        ];
        $evaluation = $this->evaluation();
        if ($evaluation !== null) {
            foreach (EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->get() as $row) {
                $attributes['outcomes.'.$row->plan_module_id] = (string) __('evaluation.form.module_grade', ['module' => $row->module_number_snapshot.' '.$row->module_name_snapshot]);
            }
        }
        foreach (EvaluationCompetency::query()->ordered()->get() as $competency) {
            $attributes['competencies.'.$competency->id] = $competency->name();
        }

        return $attributes;
    }

    private function incomplete(EvaluationIncomplete $e): void
    {
        foreach ($e->missing as $key) {
            $this->addError('evaluation', (string) __('evaluation.missing.'.$key));
        }
    }

    private function fillFrom(Evaluation $evaluation): void
    {
        $this->outcomes = [];
        foreach (EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->get() as $row) {
            $this->outcomes[$row->plan_module_id] = $row->outcome_grade?->format() ?? '';
        }
        $this->competencies = [];
        $grades = EvaluationCompetencyGrade::query()->where('evaluation_id', $evaluation->id)->get()->keyBy('evaluation_competency_id');
        foreach (EvaluationCompetency::query()->ordered()->get() as $competency) {
            $this->competencies[$competency->id] = $grades->get($competency->id)?->grade?->format() ?? '';
        }
        $this->global_comment = (string) $evaluation->global_comment;
        $this->evaluated_on = $evaluation->evaluated_on?->toDateString() ?? '';
        $this->resetValidation();
    }

    private function data(): EvaluationData
    {
        $outcomes = [];
        foreach ($this->outcomes as $planModuleId => $value) {
            $outcomes[(int) $planModuleId] = self::grade($value);
        }
        $competencies = [];
        foreach ($this->competencies as $competencyId => $value) {
            $competencies[(int) $competencyId] = self::grade($value);
        }

        return new EvaluationData(
            outcomeGrades: $outcomes,
            competencyGrades: $competencies,
            globalComment: $this->global_comment,
            evaluatedOn: $this->evaluated_on !== '' ? CarbonImmutable::parse($this->evaluated_on)->startOfDay() : null,
        );
    }

    /** A typed grade, or null when empty or not a valid 0–10 grade (validation reports it). */
    private static function grade(mixed $value): ?Grade
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        if ($value === '' || preg_match(self::GRADE_PATTERN, $value) !== 1) {
            return null;
        }
        try {
            return Grade::fromDecimal($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->findOrFail($this->placementId);
    }

    private function evaluation(): ?Evaluation
    {
        return Evaluation::query()->where('placement_id', $this->placementId)->first();
    }

    private function evaluationOrFail(): Evaluation
    {
        $this->placement(); // 404 when the placement is not visible
        $evaluation = $this->evaluation();
        abort_if($evaluation === null, 404);

        return $evaluation;
    }

    public function render(GradeCalculator $calculator, MatrixBuilder $matrices, InstructorOnDate $instructorOnDate): View
    {
        $placement = $this->placement()->load(['student', 'company', 'cycle', 'academicYear', 'tutor']);
        $this->authorize('viewAny', [Evaluation::class, $placement]);
        /** @var User $user */
        $user = auth()->user();

        $evaluation = $this->evaluation();
        $plan = StartEvaluation::activePlan($placement);
        $competencies = EvaluationCompetency::query()->ordered()->get();
        $modules = $evaluation !== null
            ? EvaluationModuleGrade::query()->where('evaluation_id', $evaluation->id)->orderBy('position')->orderBy('id')->get()
            : collect();

        // Live calculation (RF-EVA-04) from what is typed now, with the same calculator as the stored values.
        $typed = [];
        $allTyped = $competencies->isNotEmpty();
        foreach ($competencies as $competency) {
            $grade = self::grade($this->competencies[$competency->id] ?? '');
            if ($grade === null) {
                $allTyped = false;
            } else {
                $typed[] = $grade;
            }
        }
        $average = $allTyped ? $calculator->competencyAverage($typed) : null;
        $results = [];
        foreach ($modules as $row) {
            $grade = self::grade($this->outcomes[$row->plan_module_id] ?? '');
            $results[$row->plan_module_id] = $grade !== null && $average !== null ? $calculator->module($grade, $average) : null;
        }

        // Sheet 1: instructor in force on the evaluation date (today while it is empty).
        $date = $this->evaluated_on !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->evaluated_on) === 1
            ? CarbonImmutable::parse($this->evaluated_on) : CarbonImmutable::today();
        $instructorId = $instructorOnDate($placement, $date);

        return view('livewire.evaluation.form', [
            'placement' => $placement,
            'evaluation' => $evaluation,
            'plan' => $plan,
            'canStart' => $evaluation === null && $user->can('create', [Evaluation::class, $placement]),
            'editable' => $evaluation !== null && $user->can('update', $evaluation),
            'modules' => $modules,
            'competencyList' => $competencies,
            'average' => $average,
            'results' => $results,
            'rules' => $calculator->rules(),
            'instructor' => $instructorId !== null ? Instructor::query()->find($instructorId) : null,
            'references' => $plan !== null ? self::references($matrices->forPlan($plan->setRelation('placement', $placement))) : [],
            'accept' => implode(',', array_map(fn (string $e): string => '.'.$e, app(DocumentFileInspector::class)->allowedExtensions())),
            'missing' => $evaluation !== null && $evaluation->isEditable() ? CompleteEvaluation::missingFor($evaluation) : [],
        ]);
    }

    /**
     * RF-EVA-08: the degrees 1–5 of the closed follow-ups, per IE of each plan module (reference only).
     *
     * @return array<int, list<array{code: string, text: string, degrees: list<array{month: string, degree: int}>}>>
     */
    private static function references(PlanMatrix $matrix): array
    {
        $labels = [];
        foreach ($matrix->months as $month) {
            /** @var MatrixMonth $month */
            $labels[$month->key] = $month->label();
        }

        $references = [];
        foreach ($matrix->modules as $module) {
            foreach ($module->outcomes as $outcome) {
                $degrees = [];
                foreach ($outcome->degrees as $key => $degree) {
                    if ($degree !== null) {
                        $degrees[] = ['month' => $labels[$key] ?? $key, 'degree' => $degree];
                    }
                }
                $references[$module->planModuleId][] = [
                    'code' => (string) __('plan.outcome_code', ['module' => $module->number, 'number' => $outcome->number]),
                    'text' => $outcome->text,
                    'degrees' => $degrees,
                ];
            }
        }

        return $references;
    }
}
