<?php

namespace App\Livewire\Planning;

use App\Domain\Catalog\Models\Module;
use App\Domain\Placements\Models\Placement;
use App\Domain\Planning\Actions\ActivatePlan;
use App\Domain\Planning\Actions\ApplyPlanTemplate;
use App\Domain\Planning\Actions\DeletePlanActivity;
use App\Domain\Planning\Actions\MovePlanActivity;
use App\Domain\Planning\Actions\SavePlanActivity;
use App\Domain\Planning\Actions\SavePlanTemplate;
use App\Domain\Planning\Actions\StartPlan;
use App\Domain\Planning\Actions\SyncPlanModules;
use App\Domain\Planning\Actions\SyncPlanOutcomes;
use App\Domain\Planning\Exceptions\PlanChangeRejected;
use App\Domain\Planning\MatrixBuilder;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanActivity;
use App\Domain\Planning\Models\PlanModule;
use App\Domain\Planning\Models\PlanOutcome;
use App\Domain\Planning\Models\PlanTemplate;
use App\Domain\Planning\Support\MatrixMonth;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Individual plan editor of a placement (E11, RF-PLA-01/02/06), own tutor only:
 *
 *   1. Modules of the student's cycle that enter the DUAL (only the tutor's cycles, RF-CAT-04);
 *   2. IE of every chosen module;
 *   3. activities per IE with optional planned months, reordered with up/down buttons
 *      (never drag and drop, SC 2.5.7), templates, and activation (draft → active).
 *
 * Every step is stored when the tutor moves on (nothing is lost, UX-03). Route: tutor.plan.edit.
 * Admin never reaches it (C-10): the placement must be tutored by the user.
 */
#[Layout('components.layouts.app')]
class Editor extends Component
{
    public const DESCRIPTION_MAX = 2000;

    #[Locked]
    public int $placementId;

    #[Locked]
    public int $step = 1;

    /** @var list<string> step 1: module ids */
    public array $selectedModules = [];

    /** @var array<int|string, list<string>> step 2: plan_module_id => learning_outcome ids */
    public array $selectedOutcomes = [];

    /** @var array<int|string, array{description?: string, from?: string, to?: string}> new activity per plan_outcome_id */
    public array $drafts = [];

    #[Locked]
    public ?int $editingActivity = null;

    public string $editDescription = '';

    public string $editFrom = '';

    public string $editTo = '';

    #[Locked]
    public ?int $deletingActivity = null;

    public string $templateName = '';

    public string $sourceTemplate = '';

    public string $sourcePlan = '';

    /** 'template' | 'plan' waiting for the replace confirmation. */
    #[Locked]
    public ?string $pendingSource = null;

    public function mount(Placement|int|string $placement): void
    {
        /** @var User $user */
        $user = auth()->user();
        $id = $placement instanceof Placement ? (int) $placement->getKey() : (int) $placement;
        $placement = Placement::visibleTo($user)->findOrFail($id);
        $this->authorize('create', [IndividualPlan::class, $placement]);
        $this->placementId = $placement->id;

        $plan = $this->plan();
        if ($plan !== null) {
            $this->authorize('update', $plan);
            $this->loadSelection($plan);
            $this->step = $plan->modules()->exists() ? 3 : 1;
        }
    }

    public function goToStep(int $step): void
    {
        $placement = $this->placement();
        $this->authorize('create', [IndividualPlan::class, $placement]);
        $plan = $this->plan();

        $max = 1;
        if ($plan !== null && $plan->modules()->exists()) {
            $max = PlanOutcome::query()->whereIn('plan_module_id', $plan->modules()->select('plan_modules.id'))->exists() ? 3 : 2;
        }
        if ($step < 1 || $step > $max) {
            return;
        }
        if ($plan !== null) {
            $this->loadSelection($plan);
        }
        $this->step = $step;
        $this->resetValidation();
    }

    // ── Step 1 · modules ─────────────────────────────────────────────────────────

    public function saveModules(StartPlan $start, SyncPlanModules $sync): void
    {
        $placement = $this->placement();
        $this->authorize('create', [IndividualPlan::class, $placement]);
        abort_unless($this->canUseCatalog($placement), 403);
        $this->validate(
            ['selectedModules' => ['array', 'min:1'], 'selectedModules.*' => ['integer']],
            ['selectedModules.min' => __('plan.errors.no_modules')],
            ['selectedModules' => __('plan.editor.modules_legend')],
        );

        /** @var User $user */
        $user = auth()->user();
        $plan = $this->plan() ?? $start($placement, $user);
        $this->authorize('update', $plan);

        try {
            $sync($plan, array_map('intval', $this->selectedModules));
        } catch (PlanChangeRejected $e) {
            $this->addError('selectedModules', $this->reason($e));

            return;
        }

        $this->loadSelection($plan);
        $this->step = 2;
        $this->dispatch('announce', message: __('plan.editor.modules_saved'), level: 'success');
    }

    // ── Step 2 · IE ──────────────────────────────────────────────────────────────

    public function saveOutcomes(SyncPlanOutcomes $sync): void
    {
        $plan = $this->requirePlan();
        $this->authorize('update', $plan);
        abort_unless($this->canUseCatalog($this->placement()), 403);
        $this->validate(['selectedOutcomes' => ['array'], 'selectedOutcomes.*' => ['array'], 'selectedOutcomes.*.*' => ['integer']]);

        $empty = [];
        foreach ($plan->modules as $module) {
            if (($this->selectedOutcomes[$module->id] ?? []) === []) {
                $empty[] = $module->module_number_snapshot.' '.$module->module_name_snapshot;
            }
        }
        if ($empty !== []) {
            $this->addError('selectedOutcomes', __('plan.errors.module_without_outcomes', ['module' => implode(', ', $empty)]));

            return;
        }

        try {
            $sync($plan, $this->selectedOutcomes);
        } catch (PlanChangeRejected $e) {
            $this->addError('selectedOutcomes', $this->reason($e));

            return;
        }

        $this->loadSelection($plan);
        $this->step = 3;
        $this->dispatch('announce', message: __('plan.editor.outcomes_saved'), level: 'success');
    }

    // ── Step 3 · activities ──────────────────────────────────────────────────────

    public function addActivity(int $planOutcomeId, SavePlanActivity $save): void
    {
        $outcome = $this->outcome($planOutcomeId);
        $this->authorize('update', $this->requirePlan());
        $months = $this->monthKeys();
        $this->validate([
            "drafts.$planOutcomeId.description" => ['required', 'string', 'max:'.self::DESCRIPTION_MAX],
            "drafts.$planOutcomeId.from" => ['nullable', Rule::in($months)],
            "drafts.$planOutcomeId.to" => ['nullable', Rule::in($months)],
        ], [], [
            "drafts.$planOutcomeId.description" => __('plan.fields.description'),
            "drafts.$planOutcomeId.from" => __('plan.fields.planned_from'),
            "drafts.$planOutcomeId.to" => __('plan.fields.planned_to'),
        ]);

        $draft = $this->drafts[$planOutcomeId] ?? [];
        $save($outcome, (string) ($draft['description'] ?? ''), self::month($draft['from'] ?? ''), self::month($draft['to'] ?? ''));
        $this->drafts[$planOutcomeId] = ['description' => '', 'from' => '', 'to' => ''];
        $this->dispatch('announce', message: __('plan.editor.activity_added'), level: 'success');
    }

    public function editActivity(int $activityId): void
    {
        $activity = $this->activity($activityId);
        $this->authorize('update', $this->requirePlan());

        $this->editingActivity = $activity->id;
        $this->editDescription = $activity->description;
        $this->editFrom = $activity->planned_from?->format('Y-m') ?? '';
        $this->editTo = $activity->planned_to?->format('Y-m') ?? '';
        $this->resetValidation();
    }

    public function cancelActivityEdit(): void
    {
        $this->authorize('update', $this->requirePlan());
        $this->editingActivity = null;
        $this->resetValidation();
    }

    public function updateActivity(SavePlanActivity $save): void
    {
        abort_if($this->editingActivity === null, 404);
        $activity = $this->activity($this->editingActivity);
        $this->authorize('update', $this->requirePlan());
        $months = $this->monthKeys();
        $this->validate([
            'editDescription' => ['required', 'string', 'max:'.self::DESCRIPTION_MAX],
            'editFrom' => ['nullable', Rule::in($months)],
            'editTo' => ['nullable', Rule::in($months)],
        ], [], [
            'editDescription' => __('plan.fields.description'),
            'editFrom' => __('plan.fields.planned_from'),
            'editTo' => __('plan.fields.planned_to'),
        ]);

        $save($activity->planOutcome()->firstOrFail(), $this->editDescription, self::month($this->editFrom), self::month($this->editTo), $activity);
        $this->editingActivity = null;
        $this->dispatch('announce', message: __('plan.editor.activity_saved'), level: 'success');
    }

    public function moveActivity(int $activityId, int $direction, MovePlanActivity $move): void
    {
        $activity = $this->activity($activityId);
        $this->authorize('update', $this->requirePlan());
        if ($direction !== -1 && $direction !== 1) {
            return;
        }

        if ($move($activity, $direction)) {
            $this->dispatch('announce', message: __($direction < 0 ? 'plan.editor.moved_up' : 'plan.editor.moved_down', ['activity' => mb_strimwidth($activity->description, 0, 60, '…')]), level: 'info');
        }
    }

    public function askDeleteActivity(int $activityId): void
    {
        $activity = $this->activity($activityId);
        $this->authorize('update', $this->requirePlan());
        $this->deletingActivity = $activity->id;
        $this->dispatch('dialog-open', id: 'delete-activity');
    }

    public function deleteActivity(DeletePlanActivity $delete): void
    {
        if ($this->deletingActivity === null) {
            return;
        }
        $activity = $this->activity($this->deletingActivity);
        $this->authorize('update', $this->requirePlan());
        $delete($activity);
        $this->deletingActivity = null;
        if ($this->editingActivity === $activity->id) {
            $this->editingActivity = null;
        }
        $this->dispatch('dialog-close', id: 'delete-activity');
        $this->dispatch('announce', message: __('plan.editor.activity_deleted'), level: 'success');
    }

    // ── Activation ───────────────────────────────────────────────────────────────

    public function askActivate(ActivatePlan $activate): void
    {
        $plan = $this->requirePlan();
        $this->authorize('activate', $plan);

        $problems = $activate->problems($plan);
        if ($problems !== []) {
            foreach ($problems as $problem) {
                $this->addError('activation', __('plan.errors.'.$problem['reason'], $problem['params']));
            }

            return;
        }
        $this->resetValidation();
        $this->dispatch('dialog-open', id: 'activate-plan');
    }

    public function activate(ActivatePlan $activate): void
    {
        $plan = $this->requirePlan();
        $this->authorize('activate', $plan);
        /** @var User $user */
        $user = auth()->user();

        try {
            $activate($plan, $user);
        } catch (PlanChangeRejected $e) {
            $this->dispatch('dialog-close', id: 'activate-plan');
            $this->addError('activation', $this->reason($e));

            return;
        }

        $this->dispatch('dialog-close', id: 'activate-plan');
        $this->dispatch('announce', message: __('plan.editor.activated'), level: 'success');
    }

    // ── Templates and copies (RF-PLA-06) ────────────────────────────────────────

    public function saveTemplate(SavePlanTemplate $save): void
    {
        $plan = $this->requirePlan();
        $this->authorize('update', $plan);
        $this->authorize('create', PlanTemplate::class);
        $this->validate(['templateName' => ['required', 'string', 'max:120']], [], ['templateName' => __('plan.templates.name')]);

        /** @var User $user */
        $user = auth()->user();
        $save($plan, $user, $this->templateName);
        $this->templateName = '';
        $this->dispatch('announce', message: __('plan.templates.saved'), level: 'success');
    }

    public function askApplyTemplate(): void
    {
        $this->authorize('create', [IndividualPlan::class, $this->placement()]);
        $this->validate(['sourceTemplate' => ['required', 'integer']], [], ['sourceTemplate' => __('plan.templates.choose')]);
        $this->authorize('use', $this->template((int) $this->sourceTemplate));
        $this->pendingSource = 'template';
        $this->dispatch('dialog-open', id: 'replace-plan');
    }

    public function askCopyPlan(): void
    {
        $this->authorize('create', [IndividualPlan::class, $this->placement()]);
        $this->validate(['sourcePlan' => ['required', 'integer']], [], ['sourcePlan' => __('plan.templates.copy_from')]);
        $this->authorize('view', $this->sourcePlanModel((int) $this->sourcePlan));
        $this->pendingSource = 'plan';
        $this->dispatch('dialog-open', id: 'replace-plan');
    }

    public function applySource(StartPlan $start, ApplyPlanTemplate $apply): void
    {
        if ($this->pendingSource === null) {
            return;
        }
        $placement = $this->placement();
        $this->authorize('create', [IndividualPlan::class, $placement]);
        abort_unless($this->canUseCatalog($placement), 403);
        /** @var User $user */
        $user = auth()->user();
        $plan = $this->plan() ?? $start($placement, $user);
        $this->authorize('update', $plan);

        try {
            if ($this->pendingSource === 'template') {
                $template = $this->template((int) $this->sourceTemplate);
                $this->authorize('use', $template);
                $skipped = $apply($plan, $template);
            } else {
                $source = $this->sourcePlanModel((int) $this->sourcePlan);
                $this->authorize('view', $source);
                $skipped = $apply->fromPlan($plan, $source);
            }
        } catch (PlanChangeRejected $e) {
            $this->pendingSource = null;
            $this->dispatch('dialog-close', id: 'replace-plan');
            $this->addError('source', $this->reason($e));

            return;
        }

        $this->pendingSource = null;
        $this->loadSelection($plan);
        $this->step = $plan->modules()->exists() ? 3 : 1;
        $this->dispatch('dialog-close', id: 'replace-plan');
        $this->dispatch('announce', message: $skipped > 0 ? __('plan.templates.applied_skipped', ['count' => $skipped]) : __('plan.templates.applied'), level: 'success');
    }

    // ── Helpers (not callable from the browser) ─────────────────────────────────

    protected function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->findOrFail($this->placementId);
    }

    protected function plan(): ?IndividualPlan
    {
        return IndividualPlan::query()->where('placement_id', $this->placementId)->first();
    }

    protected function requirePlan(): IndividualPlan
    {
        $plan = $this->plan();
        abort_if($plan === null, 404);

        return $plan;
    }

    /** RF-CAT-04: the tutor only sees the catalogue of their own cycles. */
    protected function canUseCatalog(Placement $placement): bool
    {
        /** @var User $user */
        $user = auth()->user();

        return $user->isTutor() && $user->cycles()->whereKey($placement->cycle_id)->exists();
    }

    protected function outcome(int $planOutcomeId): PlanOutcome
    {
        $plan = $this->requirePlan();

        return PlanOutcome::query()
            ->whereKey($planOutcomeId)
            ->whereIn('plan_module_id', $plan->modules()->select('plan_modules.id'))
            ->firstOrFail();
    }

    protected function activity(int $activityId): PlanActivity
    {
        $plan = $this->requirePlan();

        return PlanActivity::query()
            ->whereKey($activityId)
            ->whereIn('plan_outcome_id', PlanOutcome::query()->select('id')->whereIn('plan_module_id', $plan->modules()->select('plan_modules.id')))
            ->firstOrFail();
    }

    protected function template(int $id): PlanTemplate
    {
        /** @var User $user */
        $user = auth()->user();

        return PlanTemplate::query()->whereKey($id)->where('owner_id', $user->id)->where('cycle_id', $this->placement()->cycle_id)->firstOrFail();
    }

    /** Another placement's plan, only among the placements the user can see (RF-ROL-01). */
    protected function sourcePlanModel(int $id): IndividualPlan
    {
        /** @var User $user */
        $user = auth()->user();
        $placement = $this->placement();
        $visible = Placement::visibleTo($user)->select('placements.id')->where('placements.cycle_id', $placement->cycle_id)->whereKeyNot($placement->id);

        return IndividualPlan::query()->whereKey($id)->whereIn('placement_id', $visible)->with('placement')->firstOrFail();
    }

    /** @return list<MatrixMonth> */
    protected function months(): array
    {
        return app(MatrixBuilder::class)->monthsFor($this->placement());
    }

    /** @return list<string> */
    protected function monthKeys(): array
    {
        return array_map(fn (MatrixMonth $m): string => $m->key, $this->months());
    }

    private static function month(?string $key): ?CarbonImmutable
    {
        if ($key === null || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $key)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m', $key) ?: null;
    }

    private function loadSelection(IndividualPlan $plan): void
    {
        $plan->load('modules.outcomes');
        $this->selectedModules = $plan->modules->pluck('module_id')->filter()->map(fn ($id): string => (string) $id)->values()->all();
        $this->selectedOutcomes = [];
        foreach ($plan->modules as $module) {
            $this->selectedOutcomes[$module->id] = $module->outcomes->pluck('learning_outcome_id')->filter()->map(fn ($id): string => (string) $id)->values()->all();
        }
    }

    private function reason(PlanChangeRejected $e): string
    {
        return (string) __('plan.errors.'.$e->reason, $e->params);
    }

    public function render(): View
    {
        $placement = $this->placement()->load(['student', 'cycle']);
        $this->authorize('create', [IndividualPlan::class, $placement]);
        /** @var User $user */
        $user = auth()->user();
        $plan = $this->plan();
        $canUseCatalog = $this->canUseCatalog($placement);

        // Step 1: active modules of the cycle + the inactive ones already in the plan.
        $chosenModuleIds = $plan?->modules()->pluck('module_id')->filter()->all() ?? [];
        $catalogModules = $canUseCatalog
            ? Module::query()->where('cycle_id', $placement->cycle_id)
                ->where(fn ($q) => $q->where('active', true)->orWhereIn('id', $chosenModuleIds))
                ->withCount(['learningOutcomes' => fn ($q) => $q->where('active', true)])
                ->orderBy('number')->get()
            : new Collection;

        /** @var Collection<int, PlanModule> $planModules */
        $planModules = $plan !== null
            ? $plan->modules()->with(['module.learningOutcomes', 'outcomes.activities'])->get()
            : new Collection;

        $sources = [];
        $templates = new Collection;
        if ($this->step === 1) {
            $templates = PlanTemplate::query()->where('owner_id', $user->id)->where('cycle_id', $placement->cycle_id)->orderBy('name')->get(['id', 'name']);
            $visible = Placement::visibleTo($user)->select('placements.id')->where('placements.cycle_id', $placement->cycle_id)->whereKeyNot($placement->id);
            $sources = IndividualPlan::query()->whereIn('placement_id', $visible)->whereHas('modules')
                ->with('placement.student')->get()
                ->map(fn (IndividualPlan $p): array => ['id' => $p->id, 'label' => $p->placement->student->full_name])
                ->sortBy('label')->values()->all();
        }

        return view('livewire.planning.editor', [
            'placement' => $placement,
            'plan' => $plan,
            'canUseCatalog' => $canUseCatalog,
            'catalogModules' => $catalogModules,
            'planModules' => $planModules,
            'months' => $this->months(),
            'templates' => $templates,
            'sources' => $sources,
            'problems' => $plan !== null && ! $plan->isActive() && $this->step === 3 ? app(ActivatePlan::class)->problems($plan) : [],
        ])->title(__('plan.editor.title').' · '.$placement->student->full_name);
    }
}
