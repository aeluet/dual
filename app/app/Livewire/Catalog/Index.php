<?php

namespace App\Livewire\Catalog;

use App\Domain\Catalog\Actions\SaveCycle;
use App\Domain\Catalog\Enums\CycleLevel;
use App\Domain\Catalog\Models\Cycle;
use App\Livewire\Catalog\Concerns\RoutesByRole;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Cycles (E2). Admin: every cycle, create and edit. Tutor: only their cycles, read-only list (RF-CAT-04).
 */
#[Layout('components.layouts.app')]
class Index extends Component
{
    use RoutesByRole;

    #[Locked]
    public ?int $editingId = null;

    public bool $formOpen = false;

    public string $code = '';

    public string $nameEu = '';

    public string $level = 'CFGS';

    public bool $active = true;

    public function mount(): void
    {
        $this->authorize('viewAny', Cycle::class);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('cycles', 'code')->ignore($this->editingId)],
            'nameEu' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::enum(CycleLevel::class)],
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'code' => (string) __('catalog.cycles.fields.code'),
            'nameEu' => (string) __('catalog.cycles.fields.name_eu'),
            'level' => (string) __('catalog.cycles.fields.level'),
        ];
    }

    public function create(): void
    {
        $this->authorize('create', Cycle::class);
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $cycleId): void
    {
        $cycle = Cycle::query()->findOrFail($cycleId);
        $this->authorize('update', $cycle);

        $this->resetValidation();
        $this->editingId = $cycle->id;
        $this->code = $cycle->code;
        $this->nameEu = $cycle->name_eu;
        $this->level = $cycle->level->value;
        $this->active = $cycle->active;
        $this->formOpen = true;
    }

    public function save(SaveCycle $save): void
    {
        $cycle = $this->editingId !== null ? Cycle::query()->findOrFail($this->editingId) : null;
        $this->authorize($cycle === null ? 'create' : 'update', $cycle ?? Cycle::class);
        $this->validate();

        $save($cycle, $this->code, $this->nameEu, CycleLevel::from($this->level), $this->active);

        $this->resetForm();
        $this->dispatch('announce', message: __('catalog.cycles.saved'), level: 'success');
    }

    public function cancel(): void
    {
        $this->authorize('viewAny', Cycle::class);
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'code', 'nameEu', 'level', 'active', 'formOpen']);
    }

    public function render(): View
    {
        $this->authorize('viewAny', Cycle::class);
        $user = $this->currentUser();

        $cycles = Cycle::query()
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->whereHas('tutors', fn (Builder $t) => $t->whereKey($user->id)))
            ->withCount(['modules', 'aliases'])
            ->withCount(['modules as outcomes_count' => fn (Builder $q) => $q->join('learning_outcomes', 'learning_outcomes.module_id', '=', 'modules.id')->where('learning_outcomes.active', true)])
            ->orderBy('code')
            ->get();

        return view('livewire.catalog.index', [
            'cycles' => $cycles,
            'isAdmin' => $user->isAdmin(),
            'levels' => CycleLevel::cases(),
            'importUrl' => $this->areaRoute('catalog.import'),
        ])->title((string) __('catalog.cycles.title'));
    }

    protected function showUrl(Cycle $cycle): string
    {
        return $this->areaRoute('catalog.show', ['cycle' => $cycle->id]);
    }
}
