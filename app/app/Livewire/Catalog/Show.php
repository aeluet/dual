<?php

namespace App\Livewire\Catalog;

use App\Domain\Catalog\Actions\AddCycleAlias;
use App\Domain\Catalog\Actions\SaveLearningOutcome;
use App\Domain\Catalog\Actions\SaveModule;
use App\Domain\Catalog\Enums\AliasSource;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Livewire\Catalog\Concerns\RoutesByRole;
use App\Support\Logging\SecurityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Catalogue of one cycle (RF-CAT-02..06): modules and IE (Basque, lang="eu"), manual edition by the admin
 * (any cycle) or a tutor of the cycle (notified to the others, C-12). Nothing is deleted: deactivated.
 * The admin also manages the cycle aliases used by the imports (RF-IMP-10).
 */
#[Layout('components.layouts.app')]
class Show extends Component
{
    use RoutesByRole;

    #[Locked]
    public int $cycleId;

    /** What the form edits: '' | 'module' | 'outcome'. */
    #[Locked]
    public string $editing = '';

    #[Locked]
    public ?int $editingId = null;

    /** Module of a new/edited IE. */
    #[Locked]
    public ?int $moduleId = null;

    public string $number = '';

    public string $text = '';

    public bool $active = true;

    public string $aliasText = '';

    public string $aliasSource = 'xlsm_es';

    public function mount(Cycle $cycle): void
    {
        $this->authorize('view', $cycle);
        $this->cycleId = $cycle->id;
    }

    protected function cycle(): Cycle
    {
        return Cycle::query()->findOrFail($this->cycleId);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $unique = $this->editing === 'module'
            ? Rule::unique('modules', 'number')->where('cycle_id', $this->cycleId)->ignore($this->editingId)
            : Rule::unique('learning_outcomes', 'number')->where('module_id', $this->moduleId)->ignore($this->editingId);

        return [
            'number' => ['required', 'integer', 'min:1', 'max:999', $unique],
            'text' => ['required', 'string', $this->editing === 'module' ? 'max:255' : 'max:2000'],
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'number' => (string) __('catalog.fields.number'),
            'text' => (string) __($this->editing === 'module' ? 'catalog.fields.module_name' : 'catalog.fields.outcome_text'),
            'aliasText' => (string) __('catalog.aliases.fields.alias'),
        ];
    }

    public function newModule(): void
    {
        $this->authorize('create', [Module::class, $this->cycle()]);
        $next = (int) Module::query()->where('cycle_id', $this->cycleId)->max('number') + 1;
        $this->openForm('module', null, null, (string) $next, '', true);
    }

    public function editModule(int $moduleId): void
    {
        $module = $this->module($moduleId);
        $this->authorize('update', $module);
        $this->openForm('module', $module->id, null, (string) $module->number, $module->name, $module->active);
    }

    public function newOutcome(int $moduleId): void
    {
        $module = $this->module($moduleId);
        $this->authorize('create', [LearningOutcome::class, $module]);
        $next = (int) LearningOutcome::query()->where('module_id', $module->id)->max('number') + 1;
        $this->openForm('outcome', null, $module->id, (string) $next, '', true);
    }

    public function editOutcome(int $outcomeId): void
    {
        $outcome = $this->outcome($outcomeId);
        $this->authorize('update', $outcome);
        $this->openForm('outcome', $outcome->id, $outcome->module_id, (string) $outcome->number, $outcome->text_eu, $outcome->active);
    }

    public function save(SaveModule $saveModule, SaveLearningOutcome $saveOutcome): void
    {
        $cycle = $this->cycle();

        if ($this->editing === 'module') {
            $module = $this->editingId !== null ? $this->module($this->editingId) : null;
            $this->authorize($module ? 'update' : 'create', $module ?? [Module::class, $cycle]);
            $this->validate();
            $saveModule($cycle, $module, (int) $this->number, $this->text, $this->active, $this->currentUser());
        } elseif ($this->editing === 'outcome' && $this->moduleId !== null) {
            $module = $this->module($this->moduleId);
            $outcome = $this->editingId !== null ? $this->outcome($this->editingId) : null;
            $this->authorize($outcome ? 'update' : 'create', $outcome ?? [LearningOutcome::class, $module]);
            $this->validate();
            $saveOutcome($module, $outcome, (int) $this->number, $this->text, $this->active, $this->currentUser());
        } else {
            return;
        }

        $this->closeForm();
        $this->dispatch('announce', message: __('catalog.saved'), level: 'success');
    }

    public function toggleModule(int $moduleId, SaveModule $saveModule): void
    {
        $module = $this->module($moduleId);
        $this->authorize('update', $module);
        $saveModule($this->cycle(), $module, $module->number, $module->name, ! $module->active, $this->currentUser());
        $this->dispatch('announce', message: __($module->active ? 'catalog.activated' : 'catalog.deactivated'), level: 'success');
    }

    public function toggleOutcome(int $outcomeId, SaveLearningOutcome $saveOutcome): void
    {
        $outcome = $this->outcome($outcomeId);
        $this->authorize('update', $outcome);
        $saveOutcome($this->module($outcome->module_id), $outcome, $outcome->number, $outcome->text_eu, ! $outcome->active, $this->currentUser());
        $this->dispatch('announce', message: __($outcome->active ? 'catalog.activated' : 'catalog.deactivated'), level: 'success');
    }

    public function cancel(): void
    {
        $this->authorize('view', $this->cycle());
        $this->closeForm();
    }

    public function addAlias(AddCycleAlias $add): void
    {
        $cycle = $this->cycle();
        $this->authorize('manageAliases', $cycle);
        $this->validate([
            'aliasText' => ['required', 'string', 'max:255'],
            'aliasSource' => ['required', Rule::enum(AliasSource::class)],
        ]);

        if ($add($cycle, $this->aliasText, AliasSource::from($this->aliasSource)) === null) {
            $this->addError('aliasText', (string) __('catalog.aliases.taken'));

            return;
        }

        $this->reset(['aliasText']);
        $this->dispatch('announce', message: __('catalog.aliases.added'), level: 'success');
    }

    public function removeAlias(int $aliasId): void
    {
        $cycle = $this->cycle();
        $this->authorize('manageAliases', $cycle);

        $alias = CycleAlias::query()->where('cycle_id', $cycle->id)->findOrFail($aliasId);
        $alias->delete();
        SecurityLog::event('cycle_alias_removed', ['cycle_id' => $cycle->id, 'alias_id' => $aliasId]);

        $this->dispatch('announce', message: __('catalog.aliases.removed'), level: 'success');
    }

    private function openForm(string $editing, ?int $id, ?int $moduleId, string $number, string $text, bool $active): void
    {
        $this->resetValidation();
        $this->editing = $editing;
        $this->editingId = $id;
        $this->moduleId = $moduleId;
        $this->number = $number;
        $this->text = $text;
        $this->active = $active;
    }

    private function closeForm(): void
    {
        $this->resetValidation();
        $this->reset(['editing', 'editingId', 'moduleId', 'number', 'text', 'active']);
    }

    private function module(int $id): Module
    {
        return Module::query()->where('cycle_id', $this->cycleId)->findOrFail($id);
    }

    private function outcome(int $id): LearningOutcome
    {
        return LearningOutcome::query()
            ->whereIn('module_id', Module::query()->select('id')->where('cycle_id', $this->cycleId))
            ->findOrFail($id);
    }

    public function render(): View
    {
        $cycle = $this->cycle();
        $this->authorize('view', $cycle);
        $user = $this->currentUser();

        $cycle->load(['modules.learningOutcomes', 'aliases']);

        return view('livewire.catalog.show', [
            'cycle' => $cycle,
            'canEdit' => $user->can('update', new Module(['cycle_id' => $cycle->id])),
            'canAliases' => $user->can('manageAliases', $cycle),
            'canImport' => $user->can('import', [Module::class, $cycle]) && $user->can('create', [ImportRun::class, ImportKind::Outcomes]),
            'isAdmin' => $user->isAdmin(),
            'sources' => AliasSource::cases(),
            'importUrl' => $this->areaRoute('catalog.import', ['cycle' => $cycle->id]),
            'backUrl' => $this->areaRoute('catalog.index'),
        ])->title($cycle->code.' · '.__('catalog.show.title'));
    }
}
