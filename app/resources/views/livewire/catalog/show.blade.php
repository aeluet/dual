<div>
    <p class="mb-2"><a href="{{ $backUrl }}" class="inline-flex items-center gap-1 min-h-11"><x-icon name="arrow-left" class="size-4" />{{ __('catalog.cycles.title') }}</a></p>
    <p class="eyebrow">{{ $cycle->code }} · {{ $cycle->level->label() }}</p>
    <h1 class="text-2xl mb-2" lang="eu">{{ $cycle->name_eu }}</h1>
    <p class="mb-4 max-w-3xl">{{ __('catalog.show.intro') }}</p>

    @if ($canEdit && ! $isAdmin)
        <div class="alert mb-6"><p class="flex gap-2"><x-icon name="info" class="shrink-0" />{{ __('catalog.show.tutor_notice') }}</p></div>
    @endif

    <div class="flex flex-wrap gap-3 mb-6">
        @if ($canImport)
            <a href="{{ $importUrl }}" class="btn btn-secondary"><x-icon name="upload" />{{ __('catalog.import.title') }}</a>
        @endif
        @if ($canEdit && $editing === '')
            <button type="button" class="btn btn-secondary" wire:click="newModule">{{ __('catalog.show.new_module') }}</button>
        @endif
    </div>

    @if ($editing !== '')
        <section class="card mb-6 max-w-3xl" aria-labelledby="catalog-form-title">
            <h2 id="catalog-form-title" class="text-lg mb-4">
                {{ __('catalog.show.form.'.$editing.($editingId ? '_edit' : '_new')) }}
            </h2>
            <x-form.error-summary />
            <form wire:submit="save" novalidate>
                <x-form.input name="number" type="number" min="1" max="999" :label="__('catalog.fields.number')" wire:model="number" required />
                @php $textError = $errors->first('text'); @endphp
                <div class="mb-4">
                    <label for="f-text" class="field-label">{{ __($editing === 'module' ? 'catalog.fields.module_name' : 'catalog.fields.outcome_text') }}
                        <span class="text-bad" aria-hidden="true">*</span><span class="sr-only">{{ __('ui.required') }}</span></label>
                    <span id="f-text-hint" class="field-hint">{{ __('catalog.fields.basque_only') }}</span>
                    <textarea id="f-text" rows="{{ $editing === 'module' ? 2 : 4 }}" lang="eu" class="field-input" wire:model="text" required aria-required="true"
                              aria-describedby="f-text-hint{{ $textError ? ' f-text-error' : '' }}" @if ($textError) aria-invalid="true" @endif></textarea>
                    @if ($textError)<p id="f-text-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $textError }}</span></p>@endif
                </div>
                <div class="flex items-center gap-2 min-h-11 mb-4">
                    <input type="checkbox" id="f-active" wire:model="active" class="size-5 accent-brand-navy">
                    <label for="f-active">{{ __('catalog.fields.active') }}</label>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                    <button type="button" class="btn btn-secondary" wire:click="cancel">{{ __('ui.cancel') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="modules-title" class="mb-10">
        <h2 id="modules-title" class="text-xl mb-3">{{ __('catalog.show.modules', ['count' => $cycle->modules->count()]) }}</h2>

        @if ($cycle->modules->isEmpty())
            <div class="card" role="status"><p>{{ __('catalog.show.empty') }}</p></div>
        @endif

        <ol class="flex flex-col gap-4">
            @foreach ($cycle->modules as $module)
                <li class="card" wire:key="module-{{ $module->id }}">
                    <div class="flex flex-wrap items-start gap-3 justify-between">
                        <h3 class="text-lg">
                            <span>{{ __('catalog.module_number', ['number' => $module->number]) }}</span>
                            <span lang="eu">{{ $module->name }}</span>
                        </h3>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($module->active)
                                <x-status-chip variant="good" icon="check-circle" :label="__('catalog.active')" />
                            @else
                                <x-status-chip variant="muted" icon="minus-circle" :label="__('catalog.inactive')" />
                            @endif
                            @if ($canEdit)
                                <button type="button" class="btn btn-link" wire:click="editModule({{ $module->id }})">{{ __('catalog.edit') }}<span class="sr-only">: {{ __('catalog.module_number', ['number' => $module->number]) }}</span></button>
                                <button type="button" class="btn btn-link" wire:click="toggleModule({{ $module->id }})">{{ $module->active ? __('catalog.deactivate') : __('catalog.activate') }}<span class="sr-only">: {{ __('catalog.module_number', ['number' => $module->number]) }}</span></button>
                            @endif
                        </div>
                    </div>

                    <ol class="mt-3 flex flex-col gap-2">
                        @foreach ($module->learningOutcomes as $outcome)
                            <li @class(['flex flex-wrap gap-2 items-start border-t border-line pt-2', 'text-muted' => ! $outcome->active]) wire:key="outcome-{{ $outcome->id }}">
                                <span class="font-bold shrink-0">{{ __('catalog.outcome_short', ['number' => $outcome->number]) }}</span>
                                <span class="flex-1 min-w-0" lang="eu">{{ $outcome->text_eu }}</span>
                                @unless ($outcome->active)
                                    <x-status-chip variant="muted" icon="minus-circle" :label="__('catalog.inactive')" />
                                @endunless
                                @if ($canEdit)
                                    <span class="flex gap-1">
                                        <button type="button" class="btn btn-link" wire:click="editOutcome({{ $outcome->id }})">{{ __('catalog.edit') }}<span class="sr-only">: {{ __('catalog.outcome_number', ['module' => $module->number, 'number' => $outcome->number]) }}</span></button>
                                        <button type="button" class="btn btn-link" wire:click="toggleOutcome({{ $outcome->id }})">{{ $outcome->active ? __('catalog.deactivate') : __('catalog.activate') }}<span class="sr-only">: {{ __('catalog.outcome_number', ['module' => $module->number, 'number' => $outcome->number]) }}</span></button>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    @if ($canEdit && $editing === '')
                        <button type="button" class="btn btn-link mt-2" wire:click="newOutcome({{ $module->id }})">{{ __('catalog.show.new_outcome') }}<span class="sr-only">: {{ __('catalog.module_number', ['number' => $module->number]) }}</span></button>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>

    @if ($canAliases)
        <section aria-labelledby="aliases-title" class="max-w-3xl">
            <h2 id="aliases-title" class="text-xl mb-2">{{ __('catalog.aliases.title') }}</h2>
            <p class="mb-3">{{ __('catalog.aliases.intro') }}</p>
            @if ($cycle->aliases->isEmpty())
                <p class="card mb-4" role="status">{{ __('catalog.aliases.empty') }}</p>
            @else
                <ul class="flex flex-col gap-2 mb-4">
                    @foreach ($cycle->aliases as $alias)
                        <li class="flex flex-wrap items-center gap-3 border-b border-line py-2" wire:key="alias-{{ $alias->id }}">
                            <span class="font-bold">{{ $alias->alias }}</span>
                            <span class="text-sm">{{ $alias->source->label() }}</span>
                            <button type="button" class="btn btn-link ms-auto" wire:click="removeAlias({{ $alias->id }})" wire:confirm="{{ __('catalog.aliases.remove_confirm', ['alias' => $alias->alias]) }}">
                                {{ __('ui.delete') }}<span class="sr-only">: {{ $alias->alias }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form wire:submit="addAlias" class="card" novalidate>
                <h3 class="text-base mb-3">{{ __('catalog.aliases.add') }}</h3>
                <x-form.input name="aliasText" :label="__('catalog.aliases.fields.alias')" :hint="__('catalog.aliases.fields.alias_hint')" wire:model="aliasText" required autocomplete="off" />
                <div class="mb-4">
                    <label for="alias-source" class="field-label">{{ __('catalog.aliases.fields.source') }}</label>
                    <select id="alias-source" class="field-input" wire:model="aliasSource">
                        @foreach ($sources as $source)
                            <option value="{{ $source->value }}">{{ $source->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('catalog.aliases.add') }}</button>
            </form>
        </section>
    @endif
</div>
