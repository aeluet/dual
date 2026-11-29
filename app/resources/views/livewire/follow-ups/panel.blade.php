<section aria-labelledby="follow-ups-title-{{ $placementId }}">
    <h2 id="follow-ups-title-{{ $placementId }}" class="text-xl mb-2">{{ __('follow_ups.panel.title') }}</h2>
    <p class="text-muted mb-4">{{ __('follow_ups.panel.intro') }}</p>

    <ol class="flex flex-col gap-4">
        @foreach ($cards as $n => $card)
            @php
                $followUp = $card['followUp'];
                $closed = $followUp?->isClosed() ?? false;
                $isEditing = $editing === $n && ! $closed;
            @endphp
            <li class="card min-w-0" wire:key="follow-up-{{ $n }}">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <h3 id="follow-up-{{ $n }}-title" class="text-lg me-auto">{{ $card['label'] }}</h3>
                    <x-status-chip :status="$followUp?->status ?? \App\Domain\FollowUps\Enums\FollowUpStatus::Open" />
                    @if (! $closed && $card['state'])
                        <x-status-chip :status="$card['state']" />
                    @endif
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-1 mb-3">
                    <dt class="font-bold">{{ __('follow_ups.fields.due_on') }}</dt>
                    <dd>{{ $card['task'] ? format_date($card['task']->due_on) : '—' }}</dd>
                    @if ($followUp?->held_on && ! $isEditing)
                        <dt class="font-bold">{{ __('follow_ups.fields.held_on') }}</dt>
                        <dd>{{ format_date($followUp->held_on) }}</dd>
                    @endif
                    @if ($followUp?->type && ! $isEditing)
                        <dt class="font-bold">{{ __('follow_ups.fields.type') }}</dt>
                        <dd>{{ $followUp->type->label() }}</dd>
                    @endif
                </dl>

                @if ($closed)
                    <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-1 mb-4">
                        <dt class="font-bold">{{ __('follow_ups.fields.attendees') }}</dt>
                        <dd>
                            {{ $followUp->attendeeLabels() === [] ? __('follow_ups.panel.only_tutor') : implode(', ', $followUp->attendeeLabels()) }}
                        </dd>
                        <dt class="font-bold">{{ __('follow_ups.fields.instructor') }}</dt>
                        <dd>{{ $followUp->instructor?->full_name ?? '—' }}</dd>
                        <dt class="font-bold">{{ __('follow_ups.fields.observations') }}</dt>
                        <dd class="whitespace-pre-line break-words">{{ $followUp->observations ?? '—' }}</dd>
                        <dt class="font-bold">{{ __('follow_ups.fields.has_incident') }}</dt>
                        <dd>
                            @if ($followUp->has_incident)
                                <x-status-chip variant="warn" icon="exclamation" :label="__('follow_ups.panel.incident_yes')" />
                            @else
                                {{ __('follow_ups.panel.incident_no') }}
                            @endif
                        </dd>
                        <dt class="font-bold">{{ __('follow_ups.fields.incidents') }}</dt>
                        <dd class="whitespace-pre-line break-words">{{ $followUp->incidents ?? '—' }}</dd>
                        <dt class="font-bold">{{ __('follow_ups.fields.agreements') }}</dt>
                        <dd class="whitespace-pre-line break-words">{{ $followUp->agreements ?? '—' }}</dd>
                        @foreach ((array) ($followUp->extra ?? []) as $key => $value)
                            @if (is_scalar($value) && \Illuminate\Support\Facades\Lang::has('follow_ups.extra.'.$key))
                                <dt class="font-bold">{{ __('follow_ups.extra.'.$key) }}</dt>
                                <dd class="whitespace-pre-line break-words">{{ $value }}</dd>
                            @endif
                        @endforeach
                        <dt class="font-bold">{{ __('follow_ups.fields.closed_at') }}</dt>
                        <dd>{{ format_datetime($followUp->closed_at) }}</dd>
                    </dl>
                    @if ($plan)
                        @php $given = $followUp->outcomes->keyBy('plan_outcome_id'); @endphp
                        <h4 class="font-bold mb-1">{{ __('follow_ups.outcomes.title') }}</h4>
                        @if ($given->isEmpty())
                            <p class="mb-4">{{ __('plan.degree_block.none_given') }}</p>
                        @else
                            <ul class="flex flex-col gap-1 mb-4" data-degrees-read>
                                @foreach ($plan->modules as $pm)
                                    @foreach ($pm->outcomes as $po)
                                        @if ($given->has($po->id))
                                            @php $deg = $given->get($po->id)->degree; @endphp
                                            <li class="flex items-start gap-2">
                                                <span class="degree degree-{{ \App\Domain\Planning\Support\PlanMatrix::degreeVariant($deg)->value }} shrink-0"><span class="sr-only">{{ __('plan.matrix.degree_sr') }}</span>{{ $deg }}</span>
                                                <span><span class="font-bold">{{ __('plan.outcome_code', ['module' => $pm->module_number_snapshot, 'number' => $po->number_snapshot]) }}</span> <span lang="eu">{{ $po->text_snapshot }}</span></span>
                                            </li>
                                        @endif
                                    @endforeach
                                @endforeach
                            </ul>
                        @endif
                    @endif
                    <p class="field-hint mb-3">{{ __('follow_ups.panel.closed_hint') }}</p>
                    <button type="button" class="btn btn-secondary" wire:click="askReopen({{ $n }})">
                        {{ __('follow_ups.panel.reopen') }}<span class="sr-only"> {{ $card['label'] }}</span>
                    </button>
                @elseif ($isEditing)
                    <livewire:reflections.latest :placement-id="$placementId" :key="'latest-reflection-'.$n" />{{-- RF-SEG-03 (E12) --}}
                    <form wire:submit="save" novalidate aria-labelledby="follow-up-{{ $n }}-title">
                        <x-form.error-summary />

                        <x-form.input name="held_on" type="date" :label="__('follow_ups.fields.held_on')" :hint="__('follow_ups.panel.held_on_hint')" wire:model.live.debounce.500ms="held_on" />
                        @if ($editingInstructor)
                            <p class="field-hint -mt-2 mb-4" role="status">{{ __('follow_ups.panel.instructor_on_date', ['name' => $editingInstructor->full_name]) }}</p>
                        @elseif ($held_on !== '')
                            <p class="field-hint -mt-2 mb-4" role="status">{{ __('follow_ups.panel.no_instructor_on_date') }}</p>
                        @endif

                        <fieldset class="mb-4" @if ($errors->has('type')) aria-describedby="f-type-error" @endif>
                            <legend class="field-label">{{ __('follow_ups.fields.type') }}</legend>
                            <div class="flex flex-col gap-1 sm:flex-row sm:flex-wrap sm:gap-x-6">
                                @foreach ($types as $value => $text)
                                    <div class="flex items-center gap-2 min-h-11">
                                        <input type="radio" id="f-type-{{ $value }}" name="type" value="{{ $value }}" wire:model="type" class="size-5 accent-brand-navy">
                                        <label for="f-type-{{ $value }}">{{ $text }}</label>
                                    </div>
                                @endforeach
                            </div>
                            @error('type')
                                <p id="f-type-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                            @enderror
                        </fieldset>

                        <fieldset class="mb-4">
                            <legend class="field-label">{{ __('follow_ups.fields.attendees') }}</legend>
                            <span class="field-hint">{{ __('follow_ups.panel.attendees_hint') }}</span>
                            <div class="flex flex-col gap-1 sm:flex-row sm:flex-wrap sm:gap-x-6">
                                @foreach ($attendeeOptions as $value => $text)
                                    <div class="flex items-center gap-2 min-h-11">
                                        <input type="checkbox" id="f-attendee-{{ $value }}" value="{{ $value }}" wire:model="attendees" class="size-5 accent-brand-navy">
                                        <label for="f-attendee-{{ $value }}">{{ $text }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>

                        @if ($planning)
                            {{-- A-3: IE worked on + degree 1-5, only with the individual plan (Phase 2, E11). --}}
                            <fieldset class="mb-4" data-block="outcomes" @error('degrees') aria-describedby="f-degrees-error" @enderror>
                                <legend class="field-label">{{ __('follow_ups.outcomes.title') }}</legend>
                                @if (! $plan)
                                    <p class="field-hint">{{ __('follow_ups.outcomes.empty') }}</p>
                                @else
                                    <p class="field-hint mb-2">{{ __('plan.degree_block.hint') }}</p>
                                    @if ($unworked !== [])
                                        <div class="alert mb-3" role="note" data-coverage-warning>
                                            <p class="font-bold flex items-center gap-2"><x-icon name="exclamation" class="size-5" />{{ __('plan.coverage.warning_final') }}</p>
                                        </div>
                                    @endif
                                    @error('degrees')
                                        <p id="f-degrees-error" class="field-error mb-2"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                                    @enderror
                                    @foreach ($plan->modules as $pm)
                                        <p class="font-bold mt-3 mb-1"><span>{{ $pm->module_number_snapshot }}</span> · <span lang="eu">{{ $pm->module_name_snapshot }}</span></p>
                                        @foreach ($pm->outcomes as $po)
                                            @php $code = __('plan.outcome_code', ['module' => $pm->module_number_snapshot, 'number' => $po->number_snapshot]); @endphp
                                            <fieldset class="border-l-4 border-line ps-3 mb-3 min-w-0" wire:key="deg-{{ $po->id }}">
                                                <legend class="mb-1">
                                                    <span class="font-bold">{{ $code }}</span> <span lang="eu">{{ $po->text_snapshot }}</span>
                                                    @if (in_array($po->id, $unworked, true))
                                                        <span class="chip chip-warn ms-1"><x-icon name="exclamation" class="size-4" /><span>{{ __('plan.degree_block.unworked') }}</span></span>
                                                    @endif
                                                </legend>
                                                <div class="flex flex-wrap gap-x-4 gap-y-1">
                                                    <div class="flex items-center gap-2 min-h-11">
                                                        <input type="radio" id="f-degree-{{ $po->id }}-0" name="degree-{{ $po->id }}" value="" wire:model="degrees.{{ $po->id }}" class="size-5 accent-brand-navy">
                                                        <label for="f-degree-{{ $po->id }}-0">{{ __('plan.degree_block.not_worked') }}</label>
                                                    </div>
                                                    @for ($d = 1; $d <= 5; $d++)
                                                        <div class="flex items-center gap-2 min-h-11">
                                                            <input type="radio" id="f-degree-{{ $po->id }}-{{ $d }}" name="degree-{{ $po->id }}" value="{{ $d }}" wire:model="degrees.{{ $po->id }}" class="size-5 accent-brand-navy">
                                                            <label for="f-degree-{{ $po->id }}-{{ $d }}"><span class="degree degree-{{ \App\Domain\Planning\Support\PlanMatrix::degreeVariant($d)->value }}">{{ $d }}</span><span class="sr-only"> {{ __('plan.degrees.'.$d) }}</span></label>
                                                        </div>
                                                    @endfor
                                                </div>
                                            </fieldset>
                                        @endforeach
                                    @endforeach
                                @endif
                            </fieldset>
                        @endif

                        <x-form.textarea name="observations" :label="__('follow_ups.fields.observations')" wire:model="observations" maxlength="{{ config('dual.follow_ups.text_max', 5000) }}" />

                        <div class="flex items-center gap-2 min-h-11 mb-2">
                            <input type="checkbox" id="f-has_incident" wire:model.live="has_incident" class="size-5 accent-brand-navy" aria-describedby="f-has_incident-hint">
                            <label for="f-has_incident" class="font-bold">{{ __('follow_ups.fields.has_incident') }}</label>
                        </div>
                        <span id="f-has_incident-hint" class="field-hint mb-4">{{ __('follow_ups.panel.has_incident_hint') }}</span>

                        <x-form.textarea name="incidents" :label="__('follow_ups.fields.incidents')" :required="$has_incident" wire:model="incidents" maxlength="{{ config('dual.follow_ups.text_max', 5000) }}" />
                        <x-form.textarea name="agreements" :label="__('follow_ups.fields.agreements')" wire:model="agreements" maxlength="{{ config('dual.follow_ups.text_max', 5000) }}" />

                        @foreach ($extraFields as $key)
                            <x-form.textarea name="extra.{{ $key }}" :label="__('follow_ups.extra.'.$key)" wire:model="extra.{{ $key }}" maxlength="{{ config('dual.follow_ups.text_max', 5000) }}" />
                        @endforeach

                        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <button type="submit" class="btn btn-secondary">{{ __('follow_ups.panel.save_draft') }}</button>
                            <button type="button" class="btn btn-primary" wire:click="askClose">{{ __('follow_ups.panel.close') }}</button>
                            <button type="button" class="btn btn-link" wire:click="cancel">{{ __('ui.cancel') }}</button>
                        </div>
                    </form>
                @else
                    <button type="button" class="btn btn-primary" wire:click="edit({{ $n }})">
                        {{ $followUp?->held_on || $followUp?->observations ? __('follow_ups.panel.continue') : __('follow_ups.panel.fill') }}<span class="sr-only"> {{ $card['label'] }}</span>
                    </button>
                @endif

                @if (($history[$n] ?? collect())->isNotEmpty())
                    <h4 class="font-bold mt-4 mb-1">{{ __('follow_ups.panel.history') }}</h4>
                    <ul class="flex flex-col gap-1">
                        @foreach ($history[$n] as $activity)
                            <li wire:key="fu-activity-{{ $activity->id }}">
                                <time datetime="{{ $activity->created_at?->toIso8601String() }}">{{ format_datetime($activity->created_at) }}</time>
                                · {{ __('follow_ups.events.'.$activity->event) }}
                                · {{ $activity->causer?->name ?? __('placement_file.history.system') }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ol>

    <x-confirm-dialog id="close-follow-up" :title="__('follow_ups.dialogs.close_title')">
        <p>{{ __('follow_ups.dialogs.close_body', ['label' => $editing ? \App\Domain\Tasks\Support\TaskLabel::for(\App\Domain\Tasks\Enums\TaskType::FollowUp, $editing) : '']) }}</p>
        <x-slot:actions>
            <button type="button" class="btn btn-primary" wire:click="close">{{ __('follow_ups.panel.close') }}</button>
        </x-slot:actions>
    </x-confirm-dialog>

    <x-confirm-dialog id="reopen-follow-up" :title="__('follow_ups.dialogs.reopen_title')"
                      :confirm-label="__('follow_ups.panel.reopen')" confirm-action="reopen">
        <p>{{ __('follow_ups.dialogs.reopen_body', ['label' => $reopeningLabel ?? '']) }}</p>
    </x-confirm-dialog>
</section>
