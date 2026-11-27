<div>
    <h1 class="text-2xl mb-2">{{ __('imports.history.title') }}</h1>
    <p class="mb-6 max-w-3xl">{{ __('imports.history.intro') }}</p>

    <section aria-labelledby="new-import" class="mb-8">
        <h2 id="new-import" class="text-lg mb-3">{{ __('imports.history.new') }}</h2>
        <ul class="grid gap-4 md:grid-cols-2 max-w-4xl">
            @foreach ($kinds as $kind)
                <li class="card flex flex-col gap-3">
                    <h3 class="text-base">{{ __('imports.upload.title.'.$kind->value) }}</h3>
                    <p class="text-sm">{{ __('imports.upload.help.'.$kind->value) }}</p>
                    <p>
                        <a href="{{ route('admin.imports.create', ['kind' => $kind->value]) }}" class="btn btn-primary">
                            <x-icon name="upload" />{{ __('imports.history.upload.'.$kind->value) }}
                        </a>
                    </p>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-sm">
            {{ __('imports.history.outcomes_hint') }}
            <a href="{{ route('admin.catalog.index') }}">{{ __('catalog.nav.catalog') }}</a>
        </p>
    </section>

    <section aria-labelledby="history-title">
        <h2 id="history-title" class="text-lg mb-3">{{ __('imports.history.list') }}</h2>
        <livewire:admin.imports.runs-table />
    </section>
</div>
