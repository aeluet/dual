<?php

namespace App\Livewire\Admin\Tutors;

use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Actions\ComputeTutorWorkload;
use App\Domain\Placements\Models\Placement;
use App\Livewire\Shared\Column;
use App\Livewire\Shared\DataTable;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * E6 · tutors with their workload (RF-TUT-02) and cycles (RF-TUT-05). Admin only.
 *
 * @extends DataTable<User>
 */
#[Layout('components.layouts.app')]
class Index extends DataTable
{
    /** @var array<int, int> */
    private array $loads = [];

    protected function authorizeAccess(): void
    {
        $this->authorize('assignTutor', Placement::class);
    }

    protected function query(): Builder
    {
        return User::query()->role(Role::Tutor->value)->with(['cycles' => fn ($q) => $q->orderBy('code')]);
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function columns(): array
    {
        return [
            Column::make('name', (string) __('tutors.fields.tutor'))->sortable()->rowHeader(),
            Column::make('load', (string) __('tutors.fields.load'))->value(fn (User $u): string => (string) ($this->loads[$u->id] ?? 0)),
            Column::make('cycles', (string) __('tutors.fields.cycles'))
                ->view('livewire.admin.tutors.partials.cycles-cell', fn (User $u): array => ['tutor' => $u]),
        ];
    }

    protected function caption(): string
    {
        return (string) __('tutors.index.caption');
    }

    protected function emptyMessage(): string
    {
        return (string) __('tutors.index.empty');
    }

    public function render(): View
    {
        $view = parent::render();
        $this->loads = app(ComputeTutorWorkload::class)();

        return view('livewire.admin.tutors.index', $view->getData())->title((string) __('tutors.index.title'));
    }
}
