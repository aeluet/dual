{{-- File upload form shared by the three imports (SEC-17/19). $extra: optional view rendered before the file field. --}}
<section class="card max-w-2xl" aria-labelledby="upload-title">
    <h2 id="upload-title" class="text-lg mb-4">{{ __('imports.upload.form_title') }}</h2>
    <x-form.error-summary />
    <form wire:submit="save" novalidate>
        @if ($extra)
            @include($extra)
        @endif

        @php $fileError = $errors->first('file'); @endphp
        <div class="mb-4">
            <label for="import-file" class="field-label">
                {{ __('imports.upload.file') }}
                <span class="text-bad" aria-hidden="true">*</span><span class="sr-only">{{ __('ui.required') }}</span>
            </label>
            <span id="import-file-hint" class="field-hint">{{ __('imports.upload.file_hint', ['types' => $accept, 'mb' => (int) round(config('dual.imports.max_kb') / 1024), 'rows' => number_format((int) config('dual.imports.max_rows'), 0, ',', '.')]) }}</span>
            <input id="import-file" type="file" wire:model="file" accept="{{ $accept }}" class="field-input" required aria-required="true"
                   aria-describedby="import-file-hint{{ $fileError ? ' import-file-error' : '' }}" @if ($fileError) aria-invalid="true" @endif>
            @if ($fileError)
                <p id="import-file-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $fileError }}</span></p>
            @endif
            <p wire:loading wire:target="file" class="field-hint mt-2" role="status">{{ __('imports.upload.uploading') }}</p>
        </div>

        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="file,save">
            <x-icon name="upload" />{{ __('imports.upload.submit') }}
        </button>
        <p class="field-hint mt-3">{{ __('imports.upload.nothing_applied') }}</p>
    </form>
</section>
