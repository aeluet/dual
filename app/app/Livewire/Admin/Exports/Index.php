<?php

namespace App\Livewire\Admin\Exports;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Exports\Actions\RequestExport;
use App\Domain\Exports\Enums\ExportKind;
use App\Domain\Exports\Enums\ExportStatus;
use App\Domain\Exports\Models\DataExport;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * E16 · "Exportaciones" (ADR-0021): the admin asks for the bulk Excel exports of an academic year
 * (placements list, tutor workload, status per cycle); they are generated in the queue and
 * listed here with their state and expiry. Only the admin's own exports. The filtered list of
 * "Mis alumnos" is exported from that screen (same queue when it is large).
 * Route: admin.exports.index.
 */
#[Layout('components.layouts.app')]
class Index extends Component
{
    public const LIMIT = 20;

    public string $year = '';

    public function mount(): void
    {
        $this->authorize('viewAny', DataExport::class);
        $this->year = (string) (AcademicYear::query()->current()->value('id') ?? '');
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function request(string $kind): void
    {
        $this->authorize('create', DataExport::class);
        $kind = ExportKind::tryFrom($kind);
        abort_if($kind === null, 404);

        $year = ctype_digit($this->year) && AcademicYear::query()->whereKey((int) $this->year)->exists() ? (int) $this->year : null;
        app(RequestExport::class)($this->user(), $kind, ['year' => $year]);

        $this->dispatch('announce', message: __('exports.requested', ['kind' => $kind->label()]), level: 'success');
    }

    public function refresh(): void
    {
        $this->authorize('viewAny', DataExport::class);
    }

    public function render(): View
    {
        $this->authorize('viewAny', DataExport::class);

        $exports = DataExport::query()->ownedBy($this->user())->latest('id')->limit(self::LIMIT)->get();

        return view('livewire.admin.exports.index', [
            'exports' => $exports,
            'kinds' => ExportKind::cases(),
            'years' => AcademicYear::query()->orderByDesc('start_year')->pluck('code', 'id')->all(),
            'hasPending' => $exports->contains(fn (DataExport $e): bool => $e->status === ExportStatus::Pending),
            'ttl' => (int) config('dual.exports.ttl_hours', 72),
        ])->title((string) __('exports.title'));
    }
}
