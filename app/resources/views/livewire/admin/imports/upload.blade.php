<div>
    <p class="mb-2"><a href="{{ route('admin.imports.index') }}" class="inline-flex items-center gap-1 min-h-11"><x-icon name="arrow-left" class="size-4" />{{ __('imports.history.title') }}</a></p>
    <h1 class="text-2xl mb-2">{{ __('imports.upload.title.'.$kind) }}</h1>
    <p class="mb-6 max-w-3xl">{{ __('imports.upload.help.'.$kind) }}</p>

    @include('livewire.admin.imports.partials.upload-form', ['accept' => $accept, 'extra' => null])
</div>
