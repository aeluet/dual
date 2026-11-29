@php
    $steps = [1 => __('plan.editor.step_modules'), 2 => __('plan.editor.step_outcomes'), 3 => __('plan.editor.step_activities')];
    $hasModules = $planModules->isNotEmpty();
    $hasOutcomes = $planModules->contains(fn ($m) => $m->outcomes->isNotEmpty());
    $reachable = [1 => true, 2 => $hasModules, 3 => $hasModules && $hasOutcomes];
    $monthLabel = fn ($date) => $date ? (new \App\Domain\Planning\Support\MatrixMonth($date))->longLabel() : null;
@endphp
<div>
    <nav aria-label="{{ __('placement_file.breadcrumb') }}" class="mb-2">
        <a href="{{ route('placements.show', ['placement' => $placement, 'tab' => 'plan']) }}" class="inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" />{{ __('plan.editor.back_to_file') }}</a>
    </nav>

    <header class="flex flex-wrap items-center gap-3 mb-6">
        <div class="me-auto">
            <p class="eyebrow">{{ $placement->cycle->code }} · {{ $placement->student->full_name }}</p>
            <h1 class="text-2xl">{{ __('plan.editor.title') }}</h1>
        </div>
        @if ($plan)
            <x-status-chip :status="$plan->status" />
        @endif
    </header>

    <ol class="flex flex-col gap-2 sm:flex-row sm:flex-wrap mb-6" aria-label="{{ __('plan.editor.steps_label') }}">
        @foreach ($steps as $n => $label)
            <li>
                <button type="button" wire:click="goToStep({{ $n }})"
                        @class(['btn w-full sm:w-auto', 'btn-primary' => $step === $n, 'btn-secondary' => $step !== $n])
                        @if ($step === $n) aria-current="step" @endif
                        @disabled(! $reachable[$n])>
                    <span>{{ __('plan.editor.step_n', ['n' => $n, 'total' => 3]) }}</span>
                    <span>· {{ $label }}</span>
                </button>
            </li>
        @endforeach
    </ol>

    <x-form.error-summary />

    @if ($step === 1)
        <section aria-labelledby="step-1-title">
            <h2 id="step-1-title" class="text-xl mb-2">{{ __('plan.editor.step_modules') }}</h2>
            @if (! $canUseCatalog)
                <div class="alert" role="status"><p>{{ __('plan.editor.no_catalog_access') }}</p></div>
            @elseif ($catalogModules->isEmpty())
                <div class="alert" role="status"><p>{{ __('plan.editor.no_modules') }}</p></div>
            @else
                <p class="text-muted mb-4">{{ __('plan.editor.modules_intro') }}</p>
                <form wire:submit="saveModules" novalidate class="card mb-6">
                    <fieldset class="mb-4" @error('selectedModules') aria-describedby="f-modules-error" @enderror>
                        <legend class="field-label">{{ __('plan.editor.modules_legend') }}</legend>
                        <div class="flex flex-col gap-1">
                            @foreach ($catalogModules as $module)
                                <div class="flex items-start gap-2 min-h-11" wire:key="module-{{ $module->id }}">
                                    <input type="checkbox" id="f-module-{{ $module->id }}" value="{{ $module->id }}" wire:model="selectedModules" class="size-5 mt-1 accent-brand-navy shrink-0" aria-describedby="f-module-{{ $module->id }}-hint">
                                    <label for="f-module-{{ $module->id }}">
                                        <span class="font-bold">{{ $module->number }}</span> · <span lang="eu">{{ $module->name }}</span>
                                        <span id="f-module-{{ $module->id }}-hint" class="block field-hint">
                                            {{ trans_choice('plan.editor.outcome_count', $module->learning_outcomes_count, ['count' => $module->learning_outcomes_count]) }}@if (! $module->active) · {{ __('plan.editor.inactive') }}@endif
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('selectedModules')
                            <p id="f-modules-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                        @enderror
                    </fieldset>
                    <button type="submit" class="btn btn-primary">{{ __('plan.editor.save_continue') }}</button>
                </form>

                <section aria-labelledby="sources-title" class="card">
                    <h3 id="sources-title" class="text-lg mb-1">{{ __('plan.templates.title') }}</h3>
                    <p class="field-hint mb-4">{{ __('plan.templates.intro') }}</p>
                    @error('source')
                        <p class="field-error mb-3" role="alert"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                    @enderror
                    <div class="grid gap-6 md:grid-cols-2">
                        <form wire:submit="askApplyTemplate" novalidate>
                            <label for="f-sourceTemplate" class="field-label">{{ __('plan.templates.choose') }}</label>
                            @if ($templates->isEmpty())
                                <p class="field-hint">{{ __('plan.templates.none') }}</p>
                            @else
                                <select id="f-sourceTemplate" wire:model="sourceTemplate" class="field-input mb-3" @error('sourceTemplate') aria-invalid="true" @enderror>
                                    <option value="">{{ __('plan.templates.select') }}</option>
                                    @foreach ($templates as $template)
                                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-secondary">{{ __('plan.templates.apply') }}</button>
                            @endif
                        </form>
                        <form wire:submit="askCopyPlan" novalidate>
                            <label for="f-sourcePlan" class="field-label">{{ __('plan.templates.copy_from') }}</label>
                            @if ($sources === [])
                                <p class="field-hint">{{ __('plan.templates.no_sources') }}</p>
                            @else
                                <select id="f-sourcePlan" wire:model="sourcePlan" class="field-input mb-3" @error('sourcePlan') aria-invalid="true" @enderror>
                                    <option value="">{{ __('plan.templates.select') }}</option>
                                    @foreach ($sources as $source)
                                        <option value="{{ $source['id'] }}">{{ $source['label'] }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-secondary">{{ __('plan.templates.copy') }}</button>
                            @endif
                        </form>
                    </div>
                </section>
            @endif
        </section>
    @elseif ($step === 2)
        <section aria-labelledby="step-2-title">
            <h2 id="step-2-title" class="text-xl mb-2">{{ __('plan.editor.step_outcomes') }}</h2>
            <p class="text-muted mb-4">{{ __('plan.editor.outcomes_intro') }}</p>
            <form wire:submit="saveOutcomes" novalidate>
                @foreach ($planModules as $planModule)
                    @php
                        $chosen = $selectedOutcomes[$planModule->id] ?? [];
                        $catalog = ($planModule->module?->learningOutcomes ?? collect())->filter(fn ($o) => $o->active || in_array((string) $o->id, $chosen, true));
                    @endphp
                    <fieldset class="card mb-4" wire:key="pm-{{ $planModule->id }}">
                        <legend class="field-label px-1"><span class="font-bold">{{ $planModule->module_number_snapshot }}</span> · <span lang="eu">{{ $planModule->module_name_snapshot }}</span></legend>
                        @forelse ($catalog as $outcome)
                            <div class="flex items-start gap-2 min-h-11" wire:key="lo-{{ $outcome->id }}">
                                <input type="checkbox" id="f-outcome-{{ $outcome->id }}" value="{{ $outcome->id }}" wire:model="selectedOutcomes.{{ $planModule->id }}" class="size-5 mt-1 accent-brand-navy shrink-0">
                                <label for="f-outcome-{{ $outcome->id }}">
                                    <span class="font-bold">{{ __('plan.outcome_code', ['module' => $planModule->module_number_snapshot, 'number' => $outcome->number]) }}</span>
                                    <span lang="eu">{{ $outcome->text_eu }}</span>
                                </label>
                            </div>
                        @empty
                            <p class="field-hint">{{ __('plan.editor.module_without_catalog') }}</p>
                        @endforelse
                    </fieldset>
                @endforeach
                @error('selectedOutcomes')
                    <p class="field-error mb-3"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                @enderror
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <button type="button" class="btn btn-secondary" wire:click="goToStep(1)">{{ __('plan.editor.back') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('plan.editor.save_continue') }}</button>
                </div>
            </form>
        </section>
    @else
        <section aria-labelledby="step-3-title">
            <h2 id="step-3-title" class="text-xl mb-2">{{ __('plan.editor.step_activities') }}</h2>
            <p class="text-muted mb-4">{{ __('plan.editor.activities_intro') }}</p>

            @foreach ($planModules as $planModule)
                <section class="mb-6" aria-labelledby="pm-title-{{ $planModule->id }}" wire:key="pm3-{{ $planModule->id }}">
                    <h3 id="pm-title-{{ $planModule->id }}" class="text-lg mb-3"><span>{{ $planModule->module_number_snapshot }}</span> · <span lang="eu">{{ $planModule->module_name_snapshot }}</span></h3>
                    @foreach ($planModule->outcomes as $outcome)
                        @php $code = __('plan.outcome_code', ['module' => $planModule->module_number_snapshot, 'number' => $outcome->number_snapshot]); @endphp
                        <article class="card mb-4 min-w-0" aria-labelledby="po-title-{{ $outcome->id }}" wire:key="po-{{ $outcome->id }}">
                            <h4 id="po-title-{{ $outcome->id }}" class="mb-3">
                                <span class="font-bold">{{ $code }}</span>
                                <span lang="eu">{{ $outcome->text_snapshot }}</span>
                            </h4>

                            @if ($outcome->activities->isEmpty())
                                <p class="field-hint mb-3">{{ __('plan.editor.no_activities') }}</p>
                            @else
                                <ol class="flex flex-col gap-3 mb-4">
                                    @foreach ($outcome->activities as $activity)
                                        <li class="border-l-4 border-line ps-3 min-w-0" wire:key="act-{{ $activity->id }}">
                                            @if ($editingActivity === $activity->id)
                                                <form wire:submit="updateActivity" novalidate>
                                                    <x-form.textarea name="editDescription" :label="__('plan.fields.description')" wire:model="editDescription" rows="3" maxlength="{{ \App\Livewire\Planning\Editor::DESCRIPTION_MAX }}" required />
                                                    @include('livewire.planning.partials.month-selects', ['fromModel' => 'editFrom', 'toModel' => 'editTo', 'idPrefix' => 'f-edit-'.$activity->id])
                                                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                                                        <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                                                        <button type="button" class="btn btn-link" wire:click="cancelActivityEdit">{{ __('ui.cancel') }}</button>
                                                    </div>
                                                </form>
                                            @else
                                                <p class="whitespace-pre-line break-words">{{ $activity->description }}</p>
                                                <p class="field-hint">
                                                    @if ($activity->planned_from || $activity->planned_to)
                                                        {{ __('plan.fields.planned') }}: {{ $monthLabel($activity->planned_from) ?? $monthLabel($activity->planned_to) }}@if ($activity->planned_from && $activity->planned_to && ! $activity->planned_from->eq($activity->planned_to)) – {{ $monthLabel($activity->planned_to) }}@endif
                                                    @else
                                                        {{ __('plan.fields.no_months') }}
                                                    @endif
                                                </p>
                                                <div class="flex flex-wrap gap-2 mt-2">
                                                    <button type="button" class="btn btn-secondary" wire:click="moveActivity({{ $activity->id }}, -1)" @disabled($loop->first)
                                                            aria-label="{{ __('plan.editor.move_up', ['activity' => \Illuminate\Support\Str::limit($activity->description, 60)]) }}">
                                                        <x-icon name="chevron-up" class="size-4" /><span aria-hidden="true">{{ __('plan.editor.up') }}</span>
                                                    </button>
                                                    <button type="button" class="btn btn-secondary" wire:click="moveActivity({{ $activity->id }}, 1)" @disabled($loop->last)
                                                            aria-label="{{ __('plan.editor.move_down', ['activity' => \Illuminate\Support\Str::limit($activity->description, 60)]) }}">
                                                        <x-icon name="chevron-down" class="size-4" /><span aria-hidden="true">{{ __('plan.editor.down') }}</span>
                                                    </button>
                                                    <button type="button" class="btn btn-link" wire:click="editActivity({{ $activity->id }})">
                                                        {{ __('plan.editor.edit') }}<span class="sr-only"> {{ \Illuminate\Support\Str::limit($activity->description, 60) }}</span>
                                                    </button>
                                                    <button type="button" class="btn btn-link" wire:click="askDeleteActivity({{ $activity->id }})">
                                                        {{ __('plan.editor.delete') }}<span class="sr-only"> {{ \Illuminate\Support\Str::limit($activity->description, 60) }}</span>
                                                    </button>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @endif

                            <form wire:submit="addActivity({{ $outcome->id }})" novalidate class="border-t border-line pt-3">
                                <x-form.textarea name="drafts.{{ $outcome->id }}.description" :label="__('plan.editor.new_activity', ['code' => $code])" wire:model="drafts.{{ $outcome->id }}.description" rows="2" maxlength="{{ \App\Livewire\Planning\Editor::DESCRIPTION_MAX }}" required />
                                @include('livewire.planning.partials.month-selects', ['fromModel' => 'drafts.'.$outcome->id.'.from', 'toModel' => 'drafts.'.$outcome->id.'.to', 'idPrefix' => 'f-new-'.$outcome->id])
                                <button type="submit" class="btn btn-secondary">{{ __('plan.editor.add_activity') }}<span class="sr-only"> {{ $code }}</span></button>
                            </form>
                        </article>
                    @endforeach
                </section>
            @endforeach

            <section aria-labelledby="activate-title" class="card mb-6">
                <h3 id="activate-title" class="text-lg mb-2">{{ __('plan.editor.activation_title') }}</h3>
                @if ($plan?->isActive())
                    <p role="status"><x-status-chip :status="$plan->status" /> {{ __('plan.editor.active_hint') }}</p>
                @else
                    <p class="mb-3">{{ __('plan.editor.activation_intro') }}</p>
                    @if ($problems !== [])
                        <ul class="list-disc ps-5 mb-3" aria-label="{{ __('plan.editor.pending_label') }}">
                            @foreach ($problems as $problem)
                                <li>{{ __('plan.errors.'.$problem['reason'], $problem['params']) }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @error('activation')
                        <p class="field-error mb-3"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                    @enderror
                    <button type="button" class="btn btn-primary" wire:click="askActivate">{{ __('plan.editor.activate') }}</button>
                @endif
            </section>

            <section aria-labelledby="save-template-title" class="card">
                <h3 id="save-template-title" class="text-lg mb-2">{{ __('plan.templates.save_title') }}</h3>
                <form wire:submit="saveTemplate" novalidate>
                    <x-form.input name="templateName" :label="__('plan.templates.name')" :hint="__('plan.templates.name_hint')" wire:model="templateName" maxlength="120" required />
                    <button type="submit" class="btn btn-secondary">{{ __('plan.templates.save') }}</button>
                </form>
            </section>
        </section>
    @endif

    <x-confirm-dialog id="delete-activity" :title="__('plan.dialogs.delete_title')" :confirm-label="__('plan.editor.delete')" confirm-action="deleteActivity" danger>
        <p>{{ __('plan.dialogs.delete_body') }}</p>
    </x-confirm-dialog>

    <x-confirm-dialog id="activate-plan" :title="__('plan.dialogs.activate_title')" :confirm-label="__('plan.editor.activate')" confirm-action="activate">
        <p>{{ __('plan.dialogs.activate_body', ['student' => $placement->student->full_name]) }}</p>
    </x-confirm-dialog>

    <x-confirm-dialog id="replace-plan" :title="__('plan.dialogs.replace_title')" :confirm-label="__('plan.dialogs.replace_confirm')" confirm-action="applySource" danger>
        <p>{{ __('plan.dialogs.replace_body', ['student' => $placement->student->full_name]) }}</p>
    </x-confirm-dialog>
</div>
