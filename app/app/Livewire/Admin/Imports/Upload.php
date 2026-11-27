<?php

namespace App\Livewire\Admin\Imports;

use App\Domain\Imports\Actions\StartImport;
use App\Domain\Imports\Enums\ImportKind;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Imports\Support\ImportPipeline;
use App\Livewire\Admin\Imports\Concerns\ValidatesImportFile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Upload of the placements (.xlsm) or calendar (.xls) Excel (RF-IMP-01, RF-CAL-01). Admin only.
 * The file is parsed in the queue; the user lands on the preview, where nothing is applied yet.
 */
#[Layout('components.layouts.app')]
class Upload extends Component
{
    use ValidatesImportFile;
    use WithFileUploads;

    #[Locked]
    public string $kind = 'placements';

    /** @var UploadedFile|null */
    public $file = null;

    public function mount(string $kind): void
    {
        $this->kind = ImportKind::from($kind)->value;
        $this->authorize('create', [ImportRun::class, $this->importKind()]);
    }

    protected function importKind(): ImportKind
    {
        return ImportKind::from($this->kind);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return ['file' => $this->fileRules($this->importKind())];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['file' => (string) __('imports.upload.file')];
    }

    public function save(StartImport $start): void
    {
        $this->authorize('create', [ImportRun::class, $this->importKind()]);
        $this->validate();

        /** @var User $user */
        $user = auth()->user();
        /** @var UploadedFile $file */
        $file = $this->file;
        $run = $start($file, $this->importKind(), $user);

        $this->redirectRoute('admin.imports.show', ['run' => $run->id], navigate: false);
    }

    public function render(): View
    {
        $this->authorize('create', [ImportRun::class, $this->importKind()]);

        return view('livewire.admin.imports.upload', [
            'importKind' => $this->importKind(),
            'accept' => '.'.implode(',.', ImportPipeline::FILES[$this->kind]['extensions']),
        ])->title((string) __('imports.upload.title.'.$this->kind));
    }
}
