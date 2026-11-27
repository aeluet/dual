<?php

namespace App\Livewire\Admin\Tutors;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\TutorCycle;
use App\Domain\Placements\Actions\AddTutorCycle;
use App\Domain\Placements\Actions\RemoveTutorCycle;
use App\Domain\Placements\Actions\SyncTutorCycles;
use App\Domain\Placements\Exceptions\CycleStillInUse;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * RF-TUT-05: the admin manages the cycles of a tutor. Auto cycles come from their students and
 * cannot be removed while in use; manual ones are added/removed here.
 */
#[Layout('components.layouts.app')]
class Cycles extends Component
{
    #[Locked]
    public int $tutorId;

    public string $cycleId = '';

    public function mount(User $tutor, SyncTutorCycles $sync): void
    {
        $this->authorize('assignTutor', Placement::class);
        abort_unless($tutor->isTutor(), 404);
        $this->tutorId = $tutor->id;
        $sync($tutor);
    }

    private function tutor(): User
    {
        return User::query()->findOrFail($this->tutorId);
    }

    public function add(AddTutorCycle $add): void
    {
        $this->authorize('assignTutor', Placement::class);
        $this->validate(['cycleId' => ['required', 'integer', Rule::exists('cycles', 'id')]], [], ['cycleId' => (string) __('tutors.fields.cycle')]);

        $add($this->tutor(), Cycle::query()->findOrFail((int) $this->cycleId));
        $this->cycleId = '';
        $this->dispatch('announce', message: __('tutors.cycles.added'), level: 'success');
    }

    public function remove(int $cycleId, RemoveTutorCycle $remove): void
    {
        $this->authorize('assignTutor', Placement::class);

        try {
            $remove($this->tutor(), Cycle::query()->findOrFail($cycleId));
            $this->dispatch('announce', message: __('tutors.cycles.removed'), level: 'success');
        } catch (CycleStillInUse $e) {
            $this->dispatch('announce', message: trans_choice('tutors.cycles.in_use', $e->placements, ['count' => $e->placements]), level: 'error');
        }
    }

    public function render(): View
    {
        $this->authorize('assignTutor', Placement::class);
        $tutor = $this->tutor();

        $entries = TutorCycle::query()->where('user_id', $tutor->id)->with('cycle')->get()->sortBy(fn (TutorCycle $e) => $e->cycle->code);
        /** @var User $admin */
        $admin = auth()->user();
        $inUse = Placement::visibleTo($admin)->where('tutor_id', $tutor->id)
            ->groupBy('cycle_id')->selectRaw('cycle_id, count(*) as aggregate')->toBase()->pluck('aggregate', 'cycle_id');

        return view('livewire.admin.tutors.cycles', [
            'tutor' => $tutor,
            'entries' => $entries,
            'inUse' => $inUse,
            'available' => Cycle::query()->where('active', true)->whereNotIn('id', $entries->pluck('cycle_id'))->orderBy('code')
                ->get(['id', 'code', 'name_eu'])->mapWithKeys(fn (Cycle $c) => [$c->id => $c->code.' · '.$c->name_eu])->all(),
        ])->title((string) __('tutors.cycles.title', ['name' => $tutor->name]));
    }
}
