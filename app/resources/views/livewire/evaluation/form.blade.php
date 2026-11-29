<section aria-labelledby="evaluation-title-{{ $placementId }}" data-evaluation>
    <div class="flex flex-wrap items-center gap-3 mb-2">
        <h2 id="evaluation-title-{{ $placementId }}" class="text-xl me-auto">{{ __('evaluation.form.title') }}</h2>
        @if ($evaluation)
            <x-status-chip :status="$evaluation->status" />
            <a href="{{ route('tutor.evaluation.pdf', $placement) }}" class="btn btn-secondary" data-evaluation-pdf>
                <x-icon name="document" />{{ __('evaluation.form.download_pdf') }}
            </a>
        @endif
    </div>
    <p class="text-muted mb-4">{{ __('evaluation.form.intro') }}</p>

    @error('evaluation')
        <div class="alert alert-error mb-4" role="alert">
            <ul class="list-disc ps-5">
                @foreach ($errors->get('evaluation') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @enderror

    @if (! $evaluation)
        <div class="card" role="status">
            @if (! $plan)
                <p>{{ __('evaluation.form.needs_plan') }}</p>
            @else
                <p class="mb-3">{{ __('evaluation.form.empty') }}</p>
                @if ($canStart)
                    <button type="button" class="btn btn-primary" wire:click="start">{{ __('evaluation.form.start') }}</button>
                @endif
            @endif
        </div>
    @else
        @if ($evaluation->isClosed())
            <div class="alert alert-success mb-4" role="status">
                <p class="font-bold flex items-center gap-2"><x-icon name="check-circle" class="size-5" />{{ __('evaluation.form.closed_notice', ['date' => format_datetime($evaluation->closed_at)]) }}</p>
            </div>
        @elseif ($evaluation->status === \App\Domain\Evaluation\Enums\EvaluationStatus::Completed)
            <div class="alert mb-4" role="status">
                <p>{{ __('evaluation.form.completed_notice') }}</p>
            </div>
        @endif

        <form wire:submit="save" novalidate aria-labelledby="evaluation-title-{{ $placementId }}">
            <x-form.error-summary />

            {{-- ─── Sheet 1 · identification, filled from the placement (RF-EVA-01) ─── --}}
            <fieldset class="card mb-4 min-w-0" data-sheet="1">
                <legend class="text-lg font-bold px-1">{{ __('evaluation.form.sheet1') }}</legend>
                <p class="field-hint mb-3">{{ __('evaluation.form.sheet1_hint') }}</p>
                <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                    <dt class="font-bold">{{ __('evaluation.form.student') }}</dt>
                    <dd>{{ $placement->student->full_name }}</dd>
                    <dt class="font-bold">{{ __('evaluation.form.dni') }}</dt>
                    <dd>{{ $placement->student->dni }}</dd>
                    <dt class="font-bold">{{ __('evaluation.form.cycle') }}</dt>
                    <dd><span lang="eu">{{ $placement->cycle->name_eu }}</span> ({{ $placement->cycle->code }}) · {{ $placement->academicYear->code }}</dd>
                    <dt class="font-bold">{{ __('evaluation.form.company') }}</dt>
                    <dd>{{ $placement->company?->name ?? '—' }}</dd>
                    <dt class="font-bold">{{ __('evaluation.form.instructor') }}</dt>
                    <dd data-instructor>
                        @if ($instructor)
                            {{ $instructor->full_name }}@if ($instructor->phone) · {{ $instructor->phone }}@endif @if ($instructor->email) · {{ $instructor->email }}@endif
                        @else
                            {{ __('evaluation.form.no_instructor') }}
                        @endif
                    </dd>
                    <dt class="font-bold">{{ __('evaluation.form.tutor') }}</dt>
                    <dd>{{ $placement->tutor?->name ?? '—' }}</dd>
                    <dt class="font-bold">{{ __('evaluation.form.centre') }}</dt>
                    <dd>{{ config('dual.centre.name') }} · {{ config('dual.centre.address') }}, {{ config('dual.centre.postal_code') }} {{ config('dual.centre.city') }}</dd>
                </dl>
            </fieldset>

            {{-- ─── Sheet 2 · learning outcomes of each plan module (RF-EVA-02, RF-EVA-08) ─── --}}
            <fieldset class="card mb-4 min-w-0" data-sheet="2">
                <legend class="text-lg font-bold px-1">{{ __('evaluation.form.sheet2') }}</legend>
                <div class="mb-4" id="evaluation-scale">
                    <p class="field-hint mb-1">{{ __('evaluation.form.scale_hint') }}</p>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                        @foreach ([0, 3, 5, 8, 10] as $n)
                            <dt class="font-bold">{{ $n }}</dt>
                            <dd>{{ __('evaluation.scale.'.$n) }}</dd>
                        @endforeach
                    </dl>
                </div>

                @forelse ($modules as $row)
                    @php
                        $key = $row->plan_module_id;
                        $fieldId = 'f-outcome-'.$key;
                        $error = $errors->first('outcomes.'.$key);
                    @endphp
                    <div class="border-l-4 border-line ps-3 mb-4 min-w-0" wire:key="module-{{ $key }}">
                        <label for="{{ $fieldId }}" class="field-label">
                            <span>{{ $row->module_number_snapshot }}</span> · <span lang="eu">{{ $row->module_name_snapshot }}</span>
                        </label>
                        <input id="{{ $fieldId }}" type="text" inputmode="decimal" autocomplete="off" maxlength="4"
                               class="field-input max-w-32" wire:model.live.debounce.500ms="outcomes.{{ $key }}"
                               aria-describedby="evaluation-scale{{ $error ? ' '.$fieldId.'-error' : '' }}"
                               @if ($error) aria-invalid="true" @endif
                               @disabled(! $editable)>
                        @if ($error)
                            <p id="{{ $fieldId }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $error }}</span></p>
                        @endif

                        <details class="mt-2" data-reference>
                            <summary class="cursor-pointer min-h-11 flex items-center">{{ __('evaluation.form.reference') }}</summary>
                            @php $outcomeRefs = $references[$key] ?? []; @endphp
                            @if ($outcomeRefs === [])
                                <p class="field-hint">{{ __('evaluation.form.reference_none') }}</p>
                            @else
                                <ul class="flex flex-col gap-1 mt-1">
                                    @foreach ($outcomeRefs as $ref)
                                        <li class="min-w-0">
                                            <span class="font-bold">{{ $ref['code'] }}</span> <span lang="eu">{{ $ref['text'] }}</span>
                                            <span class="flex flex-wrap gap-2 mt-1">
                                                @forelse ($ref['degrees'] as $d)
                                                    <span class="inline-flex items-center gap-1 text-sm">{{ $d['month'] }}:
                                                        <span class="degree degree-{{ \App\Domain\Planning\Support\PlanMatrix::degreeVariant($d['degree'])->value }}"><span class="sr-only">{{ __('plan.matrix.degree_sr') }}</span>{{ $d['degree'] }}</span>
                                                    </span>
                                                @empty
                                                    <span class="text-sm text-muted">{{ __('evaluation.form.reference_ungraded') }}</span>
                                                @endforelse
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </details>
                    </div>
                @empty
                    <p>{{ __('evaluation.form.no_modules') }}</p>
                @endforelse
            </fieldset>

            {{-- ─── Sheet 3 · personal and social competencies (RF-EVA-03) ─── --}}
            <fieldset class="card mb-4 min-w-0" data-sheet="3">
                <legend class="text-lg font-bold px-1">{{ __('evaluation.form.sheet3') }}</legend>
                <p class="field-hint mb-3">{{ __('evaluation.form.competencies_hint') }}</p>
                @foreach ($competencyList as $competency)
                    @php
                        $fieldId = 'f-competency-'.$competency->id;
                        $error = $errors->first('competencies.'.$competency->id);
                        $typed = trim((string) ($competencies[$competency->id] ?? ''));
                        $current = preg_match('/^(10([.,]0?)?|\d([.,]\d?)?)$/', $typed) === 1 ? \App\Domain\Shared\ValueObjects\Grade::fromDecimal($typed) : null;
                        $band = $current ? $competency->bandFor($current) : null;
                    @endphp
                    <div class="border-l-4 border-line ps-3 mb-4 min-w-0" wire:key="competency-{{ $competency->id }}">
                        <label for="{{ $fieldId }}" class="field-label">
                            <span lang="eu">{{ $competency->name_eu }}</span> / <span lang="es">{{ $competency->name_es }}</span>
                        </label>
                        <input id="{{ $fieldId }}" type="text" inputmode="decimal" autocomplete="off" maxlength="4"
                               class="field-input max-w-32" wire:model.live.debounce.500ms="competencies.{{ $competency->id }}"
                               aria-describedby="{{ $fieldId }}-bands{{ $error ? ' '.$fieldId.'-error' : '' }}"
                               @if ($error) aria-invalid="true" @endif
                               @disabled(! $editable)>
                        @if ($error)
                            <p id="{{ $fieldId }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $error }}</span></p>
                        @endif
                        <ul id="{{ $fieldId }}-bands" class="flex flex-col gap-1 mt-2 text-sm">
                            @foreach ($competency->descriptors as $b)
                                @php $isCurrent = $band !== null && $band['min'] === $b['min']; @endphp
                                <li @class(['rounded px-2 py-1', 'bg-light font-bold' => $isCurrent])>
                                    <span class="font-bold">{{ $b['min'] === $b['max'] ? $b['min'] : $b['min'].'–'.$b['max'] }}</span>:
                                    <span lang="eu">{{ $b['eu'] }}</span> / <span lang="es">{{ $b['es'] }}</span>
                                    @if ($isCurrent)
                                        <span class="chip chip-navy ms-1"><x-icon name="check-circle" class="size-4" /><span>{{ __('evaluation.form.current_band') }}</span></span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </fieldset>

            {{-- ─── Live calculation (RF-EVA-04, §8.4) ─── --}}
            <section class="card mb-4 min-w-0" aria-labelledby="evaluation-calc-{{ $placementId }}" data-calculation>
                <h3 id="evaluation-calc-{{ $placementId }}" class="text-lg mb-1">{{ __('evaluation.form.calculation') }}</h3>
                <p class="field-hint mb-2">{{ __('evaluation.form.calculation_hint', ['outcomes' => $rules->outcomesWeight, 'competencies' => $rules->competenciesWeight, 'module' => $rules->moduleWeight]) }}</p>
                <p class="mb-2"><span class="font-bold">{{ __('evaluation.form.average') }}:</span> <span data-average>{{ $average?->format() ?? '—' }}</span></p>
                <div class="relative overflow-x-auto" role="region" aria-labelledby="evaluation-calc-{{ $placementId }}" tabindex="0">
                    <table class="w-full text-sm">
                        <caption class="sr-only">{{ __('evaluation.form.calculation') }}</caption>
                        <thead>
                            <tr class="text-left border-b border-line">
                                <th scope="col" class="py-2 pe-3">{{ __('evaluation.form.col_module') }}</th>
                                <th scope="col" class="py-2 pe-3">{{ __('evaluation.form.col_outcomes', ['weight' => $rules->outcomesWeight]) }}</th>
                                <th scope="col" class="py-2 pe-3">{{ __('evaluation.form.col_company') }}</th>
                                <th scope="col" class="py-2">{{ __('evaluation.form.col_contribution', ['weight' => $rules->moduleWeight]) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($modules as $row)
                                @php $r = $results[$row->plan_module_id] ?? null; @endphp
                                <tr class="border-b border-line" wire:key="calc-{{ $row->plan_module_id }}">
                                    <th scope="row" class="py-2 pe-3 text-left font-normal"><span>{{ $row->module_number_snapshot }}</span> <span lang="eu">{{ $row->module_name_snapshot }}</span></th>
                                    <td class="py-2 pe-3">{{ $r?->outcomeGrade->format() ?? '—' }}</td>
                                    <td class="py-2 pe-3 font-bold" data-company>{{ $r?->companyGrade->format() ?? '—' }}</td>
                                    <td class="py-2" data-contribution>{{ $r?->contribution->format() ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- ─── Global appreciation and date (RF-EVA-05) ─── --}}
            <fieldset class="card mb-4 min-w-0">
                <legend class="text-lg font-bold px-1">{{ __('evaluation.form.closing_section') }}</legend>
                <x-form.textarea name="global_comment" :label="__('evaluation.form.global_comment')" :hint="__('evaluation.form.global_comment_hint')"
                                 wire:model="global_comment" maxlength="{{ config('dual.follow_ups.text_max', 5000) }}" :disabled="! $editable" />
                <x-form.input name="evaluated_on" type="date" :label="__('evaluation.form.evaluated_on')" :hint="__('evaluation.form.evaluated_on_hint')"
                              wire:model.blur="evaluated_on" :disabled="! $editable" class="field-input max-w-52" />
            </fieldset>

            @if ($editable)
                @if ($missing !== [] && $evaluation->status === \App\Domain\Evaluation\Enums\EvaluationStatus::Draft)
                    <p class="field-hint mb-3" data-missing>{{ __('evaluation.form.missing_intro') }} {{ implode(' · ', array_map(fn ($k) => __('evaluation.missing.'.$k), $missing)) }}</p>
                @endif
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <button type="submit" class="btn btn-secondary">{{ __('evaluation.form.save_draft') }}</button>
                    @can('complete', $evaluation)
                        <button type="button" class="btn btn-primary" wire:click="complete">{{ __('evaluation.form.complete') }}</button>
                    @endcan
                    @can('reopen', $evaluation)
                        <button type="button" class="btn btn-secondary" wire:click="reopen">{{ __('evaluation.form.reopen') }}</button>
                    @endcan
                    @can('close', $evaluation)
                        <button type="button" class="btn btn-primary" wire:click="askClose" data-close-evaluation>{{ __('evaluation.form.close') }}</button>
                    @endcan
                </div>
            @endif
        </form>

        <x-confirm-dialog id="close-evaluation" :title="__('evaluation.dialogs.close_title')" wire:ignore.self>{{-- keeps "open" while the upload re-renders the component --}}
            <p class="mb-3">{{ __('evaluation.dialogs.close_body', ['student' => $placement->student->full_name]) }}</p>
            <label for="f-signed" class="field-label">{{ __('evaluation.form.signed_file') }}</label>
            <span id="f-signed-hint" class="field-hint">{{ __('evaluation.form.signed_hint') }}</span>
            <input id="f-signed" type="file" wire:model="signed" accept="{{ $accept }}" class="field-input"
                   aria-describedby="f-signed-hint{{ $errors->has('signed') ? ' f-signed-error' : '' }}" @error('signed') aria-invalid="true" @enderror>
            @error('signed')
                <p id="f-signed-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
            @enderror
            <x-slot:actions>
                <button type="button" class="btn btn-primary" wire:click="close" wire:loading.attr="disabled" wire:target="signed,close" data-confirm-close>{{ __('evaluation.form.close') }}</button>
            </x-slot:actions>
        </x-confirm-dialog>
    @endif
</section>
