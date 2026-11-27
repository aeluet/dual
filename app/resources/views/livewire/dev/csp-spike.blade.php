<div>
    <h1 class="text-2xl mb-2">{{ __('dev.spike.title') }}</h1>
    <p class="mb-6 text-muted">{{ __('dev.spike.intro') }}</p>

    <section class="card mb-6" aria-labelledby="spike-form">
        <h2 id="spike-form" class="text-lg mb-3">1. {{ __('dev.spike.form') }}</h2>
        <form wire:submit="save" novalidate>
            <x-form.input name="name" :label="__('identity.staff.fields.name')" wire:model="name" />
            <x-form.input name="live" label="wire:model.live" wire:model.live="live" />
            <p data-testid="live-echo">{{ $live }}</p>
            <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
            <p class="mt-2" data-testid="saved-count">{{ __('dev.spike.saved_count', ['count' => $saved]) }}</p>
        </form>
    </section>

    <section class="card mb-6" aria-labelledby="spike-alpine">
        <h2 id="spike-alpine" class="text-lg mb-3">2. Alpine (x-data, x-show, x-on, x-text)</h2>
        <div x-data="counter">
            <button type="button" class="btn btn-secondary" x-on:click="increment" data-testid="alpine-inc">+1</button>
            <span data-testid="alpine-count" x-text="count"></span>
            <button type="button" class="btn btn-secondary" x-on:click="toggle" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="alpine-panel">Toggle</button>
            <div id="alpine-panel" x-show="open" x-cloak data-testid="alpine-panel">{{ __('dev.spike.visible') }}</div>
        </div>
        <div x-data="{ inline: 1 }" class="mt-2">
            <button type="button" class="btn btn-secondary" x-on:click="inline = inline + 1" data-testid="inline-inc">inline +1</button>
            <span data-testid="inline-count" x-text="inline"></span>
            <button type="button" class="btn btn-secondary" x-on:click="$wire.set('live', 'from-alpine')" data-testid="wire-from-alpine">$wire.set</button>
        </div>
    </section>

    <section class="card mb-6" aria-labelledby="spike-modal">
        <h2 id="spike-modal" class="text-lg mb-3">3. {{ __('dev.spike.modal') }}</h2>
        <button type="button" class="btn btn-secondary" data-dialog-open="spike-dialog" data-testid="open-dialog">{{ __('dev.spike.open') }}</button>
        <p class="mt-2" data-testid="confirmed">{{ $confirmed ? 'confirmed' : 'not confirmed' }}</p>
        <x-confirm-dialog id="spike-dialog" :title="__('dev.spike.modal')" confirm-action="confirmAction">
            <p>{{ __('dev.spike.modal_body') }}</p>
        </x-confirm-dialog>
    </section>

    <section class="mb-6" aria-labelledby="spike-table">
        <h2 id="spike-table" class="text-lg mb-3">4. DataTable</h2>
        <livewire:dev.spike-table />
    </section>
</div>
