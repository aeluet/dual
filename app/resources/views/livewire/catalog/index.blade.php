<div>
    <h1 class="text-2xl mb-2">{{ __('catalog.cycles.title') }}</h1>
    <p class="mb-6 max-w-3xl">{{ $isAdmin ? __('catalog.cycles.intro_admin') : __('catalog.cycles.intro_tutor') }}</p>

    <div class="flex flex-wrap gap-3 mb-6">
        @if ($isAdmin && ! $formOpen)
            <button type="button" class="btn btn-primary" wire:click="create"><x-icon name="clipboard" />{{ __('catalog.cycles.new') }}</button>
        @endif
        @if ($cycles->isNotEmpty())
            <a href="{{ $importUrl }}" class="btn btn-secondary"><x-icon name="upload" />{{ __('catalog.import.title') }}</a>
        @endif
    </div>

    @if ($isAdmin && $formOpen)
        <section class="card mb-8 max-w-2xl" aria-labelledby="cycle-form-title">
            <h2 id="cycle-form-title" class="text-lg mb-4">{{ $editingId ? __('catalog.cycles.edit_title') : __('catalog.cycles.new') }}</h2>
            <x-form.error-summary />
            <form wire:submit="save" novalidate>
                <x-form.input name="code" :label="__('catalog.cycles.fields.code')" :hint="__('catalog.cycles.fields.code_hint')" wire:model="code" autocomplete="off" required maxlength="16" />
                <x-form.input name="nameEu" :label="__('catalog.cycles.fields.name_eu')" wire:model="nameEu" autocomplete="off" required lang="eu" />
                <fieldset class="mb-4">
                    <legend class="field-label">{{ __('catalog.cycles.fields.level') }}</legend>
                    @foreach ($levels as $lvl)
                        <div class="flex items-center gap-2 min-h-11">
                            <input type="radio" id="level-{{ $lvl->value }}" value="{{ $lvl->value }}" wire:model="level" class="size-5 accent-brand-navy">
                            <label for="level-{{ $lvl->value }}">{{ $lvl->label() }}</label>
                        </div>
                    @endforeach
                </fieldset>
                <div class="flex items-center gap-2 min-h-11 mb-4">
                    <input type="checkbox" id="cycle-active" wire:model="active" class="size-5 accent-brand-navy">
                    <label for="cycle-active">{{ __('catalog.cycles.fields.active') }}</label>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                    <button type="button" class="btn btn-secondary" wire:click="cancel">{{ __('ui.cancel') }}</button>
                </div>
            </form>
        </section>
    @endif

    @if ($cycles->isEmpty())
        <div class="card" role="status"><p>{{ $isAdmin ? __('catalog.cycles.empty_admin') : __('catalog.cycles.empty_tutor') }}</p></div>
    @else
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <caption class="text-left font-bold text-brand-navy mb-2">{{ __('catalog.cycles.caption') }}</caption>
                <thead>
                    <tr class="border-b-2 border-brand-navy">
                        <th scope="col" class="py-2 px-3">{{ __('catalog.cycles.fields.code') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('catalog.cycles.fields.name_eu') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('catalog.cycles.fields.level') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('catalog.cycles.fields.content') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('catalog.cycles.fields.status') }}</th>
                        <th scope="col" class="py-2 px-3"><span class="sr-only">{{ __('catalog.cycles.fields.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cycles as $cycle)
                        <tr class="border-b border-line" wire:key="cycle-{{ $cycle->id }}">
                            <th scope="row" class="py-2 px-3">{{ $cycle->code }}</th>
                            <td class="py-2 px-3" lang="eu">{{ $cycle->name_eu }}</td>
                            <td class="py-2 px-3">{{ $cycle->level->label() }}</td>
                            <td class="py-2 px-3">{{ __('catalog.cycles.counts', ['modules' => $cycle->modules_count, 'outcomes' => $cycle->outcomes_count, 'aliases' => $cycle->aliases_count]) }}</td>
                            <td class="py-2 px-3">
                                @if ($cycle->active)
                                    <x-status-chip variant="good" icon="check-circle" :label="__('catalog.active')" />
                                @else
                                    <x-status-chip variant="muted" icon="minus-circle" :label="__('catalog.inactive')" />
                                @endif
                            </td>
                            <td class="py-2 px-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ $this->showUrl($cycle) }}" class="btn btn-secondary">{{ __('catalog.cycles.open') }}<span class="sr-only">: {{ $cycle->code }}</span></a>
                                    @if ($isAdmin)
                                        <button type="button" class="btn btn-link" wire:click="edit({{ $cycle->id }})">{{ __('catalog.edit') }}<span class="sr-only">: {{ $cycle->code }}</span></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="md:hidden flex flex-col gap-3" aria-label="{{ __('catalog.cycles.caption') }}">
            @foreach ($cycles as $cycle)
                <li class="card" wire:key="cycle-card-{{ $cycle->id }}">
                    <p class="font-bold">{{ $cycle->code }} · <span lang="eu">{{ $cycle->name_eu }}</span></p>
                    <p class="text-sm">{{ $cycle->level->label() }} · {{ __('catalog.cycles.counts', ['modules' => $cycle->modules_count, 'outcomes' => $cycle->outcomes_count, 'aliases' => $cycle->aliases_count]) }}</p>
                    <p class="my-2">
                        @if ($cycle->active)
                            <x-status-chip variant="good" icon="check-circle" :label="__('catalog.active')" />
                        @else
                            <x-status-chip variant="muted" icon="minus-circle" :label="__('catalog.inactive')" />
                        @endif
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ $this->showUrl($cycle) }}" class="btn btn-secondary">{{ __('catalog.cycles.open') }}<span class="sr-only">: {{ $cycle->code }}</span></a>
                        @if ($isAdmin)
                            <button type="button" class="btn btn-link" wire:click="edit({{ $cycle->id }})">{{ __('catalog.edit') }}<span class="sr-only">: {{ $cycle->code }}</span></button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
