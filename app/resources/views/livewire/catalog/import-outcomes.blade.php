<div>
    <p class="mb-2"><a href="{{ $backUrl }}" class="inline-flex items-center gap-1 min-h-11"><x-icon name="arrow-left" class="size-4" />{{ __('catalog.cycles.title') }}</a></p>
    <h1 class="text-2xl mb-2">{{ __('catalog.import.title') }}</h1>
    <p class="mb-6 max-w-3xl">{{ __('catalog.import.help') }}</p>

    @if ($cycles->isEmpty())
        <div class="card" role="status"><p>{{ __('catalog.cycles.empty_tutor') }}</p></div>
    @else
        @include('livewire.admin.imports.partials.upload-form', ['accept' => $accept, 'extra' => 'livewire.catalog.partials.cycle-select'])
    @endif
</div>
