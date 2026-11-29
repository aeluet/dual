<?php

namespace App\Livewire\Placements;

use App\Domain\Placements\Models\Placement;
use App\Domain\Reflections\Models\StudentReflection;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Placement file (RF-EXP-01): tabs Datos · Plan · Seguimientos · Reflexiones · Evaluación ·
 * Documentos · Historial, each shown by PlacementPolicy (§3) and the phase flags (ADR-10):
 *  - admin: administrative data, documents and history — no tutoring tabs (C-10);
 *  - own tutor: everything enabled in this phase;
 *  - student: their data (read only), documents, their reflections and, with planning on, the plan.
 * Each tab body is its own Livewire component, so the client-side tab state survives updates.
 */
#[Layout('components.layouts.app')]
class Show extends Component
{
    #[Locked]
    public Placement $placement;

    /** Tab opened first; ?tab=plan deep-links into a tab the user can see (E11: student home). */
    #[Locked]
    public string $activeTab = 'data';

    /** B7: a placement the user cannot see answers 404, not 403 (its existence is not revealed). */
    public function mount(Placement|int|string $placement): void
    {
        /** @var User $user */
        $user = auth()->user();
        $id = $placement instanceof Placement ? (int) $placement->getKey() : (int) $placement;
        $placement = Placement::visibleTo($user)->findOrFail($id);
        $this->authorize('view', $placement);
        $this->placement = $placement->load(['student', 'cycle', 'academicYear']);

        $requested = request()->query('tab');
        if (is_string($requested) && array_key_exists($requested, $this->tabs())) {
            $this->activeTab = $requested;
        }
    }

    /** @return array<string, string> tab key => label, in the spec order */
    protected function tabs(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $p = $this->placement;
        $features = (array) config('dual.features');

        $tabs = ['data' => true];
        $tabs['plan'] = ! empty($features['planning']) && $user->can('viewPlan', $p);
        $tabs['follow_ups'] = $user->can('viewTutoring', $p);
        $tabs['reflections'] = ! empty($features['reflections']) && $user->can('viewAny', [StudentReflection::class, $p]);
        $tabs['evaluation'] = ! empty($features['evaluation']) && $user->can('viewTutoring', $p);
        $tabs['documents'] = true;
        $tabs['history'] = $user->can('viewHistory', $p);

        $labels = [];
        foreach (array_keys(array_filter($tabs)) as $key) {
            $labels[$key] = (string) __('placements.tabs.'.$key);
        }

        return $labels;
    }

    public function render(): View
    {
        $this->authorize('view', $this->placement);

        return view('livewire.placements.show', ['tabs' => $this->tabs()])
            ->title($this->placement->student->full_name);
    }
}
