<?php

namespace App\Livewire\Catalog;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\CycleAlias;
use App\Domain\Catalog\Models\Module;
use App\Domain\Imports\Actions\StartImport;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Shared\Normalizers\CycleName;
use App\Livewire\Admin\Imports\Concerns\ValidatesImportFile;
use App\Livewire\Catalog\Concerns\RoutesByRole;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Upload of IE_Ziklo_<CODE>.xlsx (RF-CAT-01): the cycle is chosen, or deduced from the file name.
 * Admin: any cycle; tutor: their cycles only.
 */
#[Layout('components.layouts.app')]
class ImportOutcomes extends Component
{
    use RoutesByRole;
    use ValidatesImportFile;
    use WithFileUploads;

    public string $cycleId = '';

    /** @var UploadedFile|null */
    public $file = null;

    public bool $deduced = false;

    public function mount(): void
    {
        $this->authorize('create', [ImportRun::class, ImportKind::Outcomes]);

        $requested = (int) request()->query('cycle', 0);
        if ($requested > 0 && $this->cycles()->contains('id', $requested)) {
            $this->cycleId = (string) $requested;
        }
    }

    /**
     * Cycles the user may import into (RF-CAT-04).
     *
     * @return Collection<int, Cycle>
     */
    private function cycles(): Collection
    {
        $user = $this->currentUser();

        return Cycle::query()
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->whereHas('tutors', fn (Builder $t) => $t->whereKey($user->id)))
            ->orderBy('code')
            ->get();
    }

    /** RF-CAT-01: deduce the cycle from "IE_Ziklo_<CODE>.xlsx". */
    public function updatedFile(): void
    {
        $this->authorize('create', [ImportRun::class, ImportKind::Outcomes]);
        $this->deduced = false;

        if (! $this->file instanceof UploadedFile) {
            return;
        }

        $code = CycleName::codeFromIeFileName($this->file->getClientOriginalName());
        if ($code === null) {
            return;
        }

        $cycle = Cycle::query()->where('code', $code)->first() ?? CycleAlias::resolve($code);
        if ($cycle !== null && $this->cycles()->contains('id', $cycle->id)) {
            $this->cycleId = (string) $cycle->id;
            $this->deduced = true;
        }
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'cycleId' => ['required', 'in:'.$this->cycles()->pluck('id')->implode(',')],
            'file' => $this->fileRules(ImportKind::Outcomes),
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'cycleId' => (string) __('catalog.import.cycle'),
            'file' => (string) __('imports.upload.file'),
        ];
    }

    public function save(StartImport $start): void
    {
        $this->authorize('create', [ImportRun::class, ImportKind::Outcomes]);
        $this->validate();

        $cycle = Cycle::query()->findOrFail((int) $this->cycleId);
        $this->authorize('import', [Module::class, $cycle]);

        /** @var UploadedFile $file */
        $file = $this->file;
        $run = $start($file, ImportKind::Outcomes, $this->currentUser(), $cycle->id);

        $this->redirect($this->previewUrl($run), navigate: false);
    }

    private function previewUrl(ImportRun $run): string
    {
        return $this->currentUser()->isAdmin()
            ? route('admin.imports.show', ['run' => $run->id])
            : route('tutor.catalog.imports.show', ['run' => $run->id]);
    }

    public function render(): View
    {
        $this->authorize('create', [ImportRun::class, ImportKind::Outcomes]);

        return view('livewire.catalog.import-outcomes', [
            'cycles' => $this->cycles(),
            'accept' => '.xlsx',
            'backUrl' => $this->areaRoute('catalog.index'),
        ])->title((string) __('catalog.import.title'));
    }
}
