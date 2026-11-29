<section class="card" aria-labelledby="documents-title-{{ $placementId }}">
    <h2 id="documents-title-{{ $placementId }}" class="text-lg mb-4">{{ __('documents.panel.title') }}</h2>

    {{-- RF-DOC-05: mandatory documents checklist --}}
    <h3 class="text-base mb-2">{{ __('documents.panel.checklist') }}</h3>
    <ul class="mb-6 space-y-1">
        @foreach ($requiredTypes as $required)
            @php $isMissing = in_array($required, $missing, true); @endphp
            <li class="flex flex-wrap items-center gap-2">
                <x-status-chip :variant="$isMissing ? 'warn' : 'good'" :icon="$isMissing ? 'exclamation' : 'check-circle'"
                               :label="$isMissing ? __('documents.panel.missing') : __('documents.panel.present')" />
                <span>{{ $required->label() }}</span>
            </li>
        @endforeach
    </ul>

    @if ($groups->isEmpty())
        <p class="mb-6" role="status">{{ __('documents.panel.empty') }}</p>
    @else
        {{-- The table scrolls inside its own focusable region at 320 px, never the page (SC 1.4.10). --}}
        <div class="relative overflow-x-auto mb-6" role="region" aria-labelledby="documents-caption-{{ $placementId }}" tabindex="0">
        <table class="w-full text-left border-collapse">
            <caption id="documents-caption-{{ $placementId }}" class="text-left font-bold text-brand-navy mb-2">{{ __('documents.panel.caption') }}</caption>
            <thead>
                <tr class="border-b-2 border-brand-navy">
                    <th scope="col" class="py-2 px-3">{{ __('documents.panel.type') }}</th>
                    <th scope="col" class="py-2 px-3">{{ __('documents.panel.file') }}</th>
                    <th scope="col" class="py-2 px-3">{{ __('documents.panel.version') }}</th>
                    <th scope="col" class="py-2 px-3">{{ __('documents.panel.uploaded_at') }}</th>
                    <th scope="col" class="py-2 px-3"><span class="sr-only">{{ __('documents.panel.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($groups as $versions)
                    @foreach ($versions as $document)
                        <tr class="border-b border-line" wire:key="doc-{{ $document->id }}">
                            <th scope="row" class="py-2 px-3 font-bold">
                                {{ $document->type->label() }}
                                @if (! $loop->first)
                                    <span class="text-muted font-normal">({{ __('documents.panel.previous') }})</span>
                                @endif
                            </th>
                            <td class="py-2 px-3 break-all">{{ $document->original_name }}</td>
                            <td class="py-2 px-3">{{ $document->version }}</td>
                            <td class="py-2 px-3">{{ format_datetime($document->created_at) }}</td>
                            <td class="py-2 px-3">
                                <div class="flex flex-wrap gap-2">
                                    <a class="btn btn-secondary" href="{{ route('documents.download', $document) }}">
                                        <x-icon name="document" />{{ __('documents.panel.download') }}
                                        <span class="sr-only">{{ $document->original_name }}</span>
                                    </a>
                                    @if ($canManage && in_array($document->id, $locked, true))
                                        <span class="chip chip-good"><x-icon name="check-circle" class="size-4" /><span>{{ __('documents.panel.locked_signed_evaluation') }}</span></span>
                                    @elseif ($canManage)
                                        <button type="button" class="btn btn-danger" wire:click="askDelete({{ $document->id }})">
                                            {{ __('ui.delete') }}<span class="sr-only"> {{ $document->original_name }}</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
        </div>
    @endif

    @if ($canManage)
        <h3 class="text-base mb-2">{{ __('documents.panel.upload_title') }}</h3>
        <x-form.error-summary />
        <form wire:submit="save" novalidate>
            <div class="mb-4">
                <label for="doc-type-{{ $placementId }}" class="field-label">{{ __('documents.panel.type') }}</label>
                <select id="doc-type-{{ $placementId }}" class="field-input" wire:model="type">
                    @foreach ($types as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
                <span class="field-hint">{{ __('documents.panel.version_hint') }}</span>
            </div>

            @php $fileError = $errors->first('upload'); @endphp
            <div class="mb-4">
                <label for="doc-file-{{ $placementId }}" class="field-label">
                    {{ __('documents.panel.file') }}
                    <span class="text-bad" aria-hidden="true">*</span><span class="sr-only">{{ __('ui.required') }}</span>
                </label>
                <span id="doc-file-{{ $placementId }}-hint" class="field-hint">{{ __('documents.panel.file_hint', ['max' => $maxMb]) }}</span>
                <input id="doc-file-{{ $placementId }}" type="file" wire:model="upload" accept="{{ $accept }}" class="field-input"
                       aria-required="true"
                       aria-describedby="doc-file-{{ $placementId }}-hint @if ($fileError) doc-file-{{ $placementId }}-error @endif"
                       @if ($fileError) aria-invalid="true" @endif>
                @if ($fileError)
                    <p id="doc-file-{{ $placementId }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $fileError }}</span></p>
                @endif
                <p wire:loading wire:target="upload" class="field-hint" role="status">{{ __('documents.panel.uploading') }}</p>
            </div>

            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="upload,save">
                <x-icon name="upload" />{{ __('documents.panel.submit') }}
            </button>
        </form>

        <x-confirm-dialog id="delete-document-{{ $placementId }}" :title="__('documents.panel.delete_title')" :confirm-label="__('ui.delete')" confirm-action="delete" danger>
            <p>{{ __('documents.panel.delete_body', ['name' => $deleting?->original_name ?? '', 'type' => $deleting?->type->label() ?? '', 'version' => $deleting?->version ?? '']) }}</p>
        </x-confirm-dialog>
    @endif
</section>
