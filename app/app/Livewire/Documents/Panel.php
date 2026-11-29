<?php

namespace App\Livewire\Documents;

use App\Domain\Documents\Actions\DeleteDocument;
use App\Domain\Documents\Actions\StoreDocument;
use App\Domain\Documents\Enums\DocumentType;
use App\Domain\Documents\Exceptions\InvalidDocumentFile;
use App\Domain\Documents\Models\Document;
use App\Domain\Documents\Support\DocumentFileInspector;
use App\Domain\Documents\Support\DocumentVisibility;
use App\Domain\Documents\Support\RequiredDocuments;
use App\Domain\Evaluation\Enums\EvaluationStatus;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Placements\Models\Placement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Documents of a placement (RF-DOC-01…06), self-contained for the placement file (E5):
 *
 *   <livewire:documents.panel :placement="$placement" />
 *
 * Admin, own tutor and own student see the list, the mandatory checklist and download every
 * version; only admin and own tutor upload and delete (DocumentPolicy). Download links go to
 * DocumentDownloadController (documents.download).
 * B6: users who cannot upload (the student) cannot even start a temporary Livewire upload.
 */
class Panel extends Component
{
    use WithFileUploads {
        _startUpload as private livewireStartUpload;
    }

    #[Locked]
    public int $placementId;

    public string $type = 'contract';

    /** @var TemporaryUploadedFile|null */
    public $upload = null;

    #[Locked]
    public ?int $deletingId = null;

    public function mount(Placement $placement): void
    {
        $this->authorize('viewAny', [Document::class, $placement]);
        $this->placementId = $placement->id;
    }

    /**
     * B6: the signed temporary-upload URL is only handed out to users who may upload here.
     *
     * @param  string  $name
     * @param  array<int, array<string, mixed>>  $fileInfo
     * @param  bool  $isMultiple
     */
    public function _startUpload($name, $fileInfo, $isMultiple): void
    {
        $this->authorize('create', [Document::class, $this->placement()]);
        $this->livewireStartUpload($name, $fileInfo, $isMultiple);
    }

    public function updatingUpload(mixed $value): void
    {
        if ($value !== null) {
            $this->authorize('create', [Document::class, $this->placement()]);
        }
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $extensions = implode(',', app(DocumentFileInspector::class)->allowedExtensions());

        return [
            'type' => ['required', Rule::enum(DocumentType::class)->only(DocumentType::uploadable())],
            'upload' => ['required', 'file', 'max:'.(int) config('dual.documents.max_kb', 10240), 'extensions:'.$extensions, 'mimes:'.$extensions],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'type' => (string) __('documents.panel.type'),
            'upload' => (string) __('documents.panel.file'),
        ];
    }

    public function save(StoreDocument $store): void
    {
        $placement = $this->placement();
        $this->authorize('create', [Document::class, $placement]);
        $this->validate();

        /** @var UploadedFile $file */
        $file = $this->upload;
        /** @var User $user */
        $user = auth()->user();

        try {
            $document = $store($placement, DocumentType::from($this->type), $file, $user);
        } catch (InvalidDocumentFile $e) {
            $this->addError('upload', (string) __($e->messageKey()));

            return;
        }

        $this->reset('upload');
        $this->dispatch('announce', message: __('documents.panel.uploaded', ['type' => $document->type->label(), 'version' => $document->version]), level: 'success');
        $this->dispatch('documents-changed', placementId: $placement->id);
    }

    public function askDelete(int $documentId): void
    {
        $document = $this->document($documentId);
        $this->authorize('delete', $document);

        $this->deletingId = $document->id;
        $this->dispatch('dialog-open', id: 'delete-document-'.$this->placementId);
    }

    public function delete(DeleteDocument $delete): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $document = $this->document($this->deletingId);
        $this->authorize('delete', $document);

        $delete($document);
        $this->deletingId = null;
        $this->dispatch('announce', message: __('documents.panel.deleted'), level: 'success');
        $this->dispatch('documents-changed', placementId: $this->placementId);
    }

    public function render(RequiredDocuments $required, DocumentFileInspector $inspector): View
    {
        $placement = $this->placement();
        $this->authorize('viewAny', [Document::class, $placement]);

        /** @var User $user */
        $user = auth()->user();
        $hidden = array_map(fn (DocumentType $t): string => $t->value, DocumentVisibility::hiddenTypes($user, $placement));
        $documents = Document::query()
            ->where('placement_id', $placement->id)
            ->when($hidden !== [], fn ($q) => $q->whereNotIn('type', $hidden)) // ADR-0020
            ->with('uploader')
            ->orderBy('type')->orderByDesc('version')
            ->get();

        $uploadedTypes = $documents->map(fn (Document $d): string => $d->type->value)->unique()->values()->all();
        $deleting = $this->deletingId !== null ? $documents->firstWhere('id', $this->deletingId) : null;
        // RF-EVA-06: the signed ficha of a closed evaluation cannot be deleted (DocumentPolicy::delete).
        $locked = Evaluation::query()->where('placement_id', $placement->id)
            ->where('status', EvaluationStatus::Closed->value)->whereNotNull('signed_document_id')
            ->pluck('signed_document_id')->map(fn ($id): int => (int) $id)->all();

        return view('livewire.documents.panel', [
            'groups' => $documents->groupBy(fn (Document $d): string => $d->type->value),
            'requiredTypes' => $required->types(),
            'missing' => $required->missing($placement, $uploadedTypes),
            'canManage' => auth()->user()?->can('create', [Document::class, $placement]) ?? false,
            'types' => DocumentType::uploadable(),
            'locked' => $locked,
            'accept' => implode(',', array_map(fn (string $e): string => '.'.$e, $inspector->allowedExtensions())),
            'maxMb' => intdiv((int) config('dual.documents.max_kb', 10240), 1024),
            'deleting' => $deleting,
        ]);
    }

    private function placement(): Placement
    {
        /** @var User $user */
        $user = auth()->user();

        return Placement::visibleTo($user)->findOrFail($this->placementId);
    }

    private function document(int $id): Document
    {
        return Document::query()->where('placement_id', $this->placementId)->findOrFail($id);
    }
}
