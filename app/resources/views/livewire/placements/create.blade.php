<div>
    <nav aria-label="{{ __('placement_file.breadcrumb') }}" class="mb-2">
        <a href="{{ route('placements.index') }}" class="inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" />{{ __('students.list.title') }}</a>
    </nav>
    <h1 class="text-2xl mb-2">{{ __('students.create.title') }}</h1>
    <p class="mb-6 text-muted">{{ __('students.create.intro') }}</p>

    @if ($draftRestored)
        <div class="alert mb-6 flex flex-wrap items-center gap-3" role="status">
            <span class="me-auto">{{ __('students.create.draft.restored') }}</span>
            <button type="button" class="btn btn-secondary" wire:click="discardDraft">{{ __('students.create.draft.discard') }}</button>
        </div>
    @endif

    <x-form.error-summary />

    <form wire:submit="save" novalidate class="grid gap-6">
        {{-- 1. Student --}}
        <fieldset class="card">
            <legend class="text-lg font-bold text-brand-navy px-1">{{ __('students.create.sections.student') }}</legend>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-form.input name="student.dni" :label="__('students.create.fields.dni')" :hint="__('students.create.fields.dni_hint')"
                              wire:model.live.debounce.500ms="student.dni" required autocomplete="off" />
                <div aria-live="polite">
                    @if ($existing)
                        <div class="alert mb-4">
                            <p class="font-bold">{{ __('students.create.linked.title') }}</p>
                            <p>{{ __('students.create.linked.body', ['name' => $existing->full_name]) }}</p>
                            @if ($alreadyThisYear)
                                <p class="field-error">{{ __('students.create.already_exists') }}</p>
                            @endif
                        </div>
                    @endif
                </div>
                @unless ($existing)
                    <x-form.input name="student.first_name" :label="__('students.create.fields.first_name')" wire:model.blur="student.first_name" required autocomplete="off" />
                    <x-form.input name="student.last_name_1" :label="__('students.create.fields.last_name_1')" wire:model.blur="student.last_name_1" required autocomplete="off" />
                    <x-form.input name="student.last_name_2" :label="__('students.create.fields.last_name_2')" wire:model.blur="student.last_name_2" autocomplete="off" />
                    <x-placements.select name="student.sex" :label="__('students.create.fields.sex')" :options="__('students.sex')" placeholder="—" wire:model.change="student.sex" />
                @endunless
                <x-form.input name="student.email" type="email" :label="__('students.create.fields.email')" :hint="__('students.create.fields.email_hint')"
                              wire:model.blur="student.email" autocomplete="off" />
            </div>
        </fieldset>

        {{-- 2. Training --}}
        <fieldset class="card">
            <legend class="text-lg font-bold text-brand-navy px-1">{{ __('students.create.sections.training') }}</legend>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-placements.select name="training.cycle_id" :label="__('students.create.fields.cycle_id')" :options="$cycles" :placeholder="__('students.create.choose')" wire:model.change="training.cycle_id" required />
                <x-placements.select name="training.academic_year_id" :label="__('students.create.fields.academic_year_id')" :options="$years" wire:model.change="training.academic_year_id" required />
                <x-placements.select name="training.modality" :label="__('students.create.fields.modality')" :options="\App\Domain\Placements\Enums\Modality::options()" wire:model.change="training.modality" required />
                <x-placements.select name="training.contract_type" :label="__('students.create.fields.contract_type')" :options="\App\Domain\Placements\Enums\ContractType::options()" placeholder="—" wire:model.change="training.contract_type" />
            </div>
        </fieldset>

        {{-- 3. Company --}}
        <fieldset class="card">
            <legend class="text-lg font-bold text-brand-navy px-1">{{ __('students.create.sections.company') }}</legend>
            <div class="flex flex-wrap gap-4 mb-4" role="radiogroup" aria-label="{{ __('students.create.sections.company') }}">
                <label class="inline-flex items-center gap-2 min-h-11"><input type="radio" name="companyMode" value="existing" wire:model.live="companyMode" class="size-5 accent-brand-navy">{{ __('students.create.company.mode_existing') }}</label>
                <label class="inline-flex items-center gap-2 min-h-11"><input type="radio" name="companyMode" value="new" wire:model.live="companyMode" class="size-5 accent-brand-navy">{{ __('students.create.company.mode_new') }}</label>
            </div>

            @if ($companyMode === 'existing')
                @if ($selectedCompany)
                    <div class="alert mb-2 flex flex-wrap items-center gap-3">
                        <dl class="me-auto grid grid-cols-[auto_1fr] gap-x-3">
                            <dt class="font-bold">{{ __('students.create.company.name') }}</dt><dd>{{ $selectedCompany->name }}</dd>
                            <dt class="font-bold">{{ __('students.create.company.cif') }}</dt><dd>{{ $selectedCompany->cif }}</dd>
                            <dt class="font-bold">{{ __('students.create.company.territory') }}</dt><dd>{{ $selectedCompany->territory ?? '—' }}</dd>
                        </dl>
                        <button type="button" class="btn btn-secondary" wire:click="clearCompany">{{ __('students.create.company.change') }}</button>
                    </div>
                @else
                    <x-form.input name="companySearch" type="search" :label="__('students.create.company.search')" :hint="__('students.create.company.search_hint')"
                                  wire:model.live.debounce.300ms="companySearch" autocomplete="off" />
                    @include('livewire.placements.partials.company-results', ['results' => $companyResults])
                    @error('companyId')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            @else
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <x-form.input name="newCompany.cif" :label="__('students.create.company.cif')" wire:model.blur="newCompany.cif" required autocomplete="off" />
                    <x-form.input name="newCompany.name" :label="__('students.create.company.name')" wire:model.blur="newCompany.name" required autocomplete="off" />
                    <x-form.input name="newCompany.territory" :label="__('students.create.company.territory')" wire:model.blur="newCompany.territory" autocomplete="off" />
                </div>
                <p class="field-hint">{{ __('students.create.company.new_hint') }}</p>
            @endif
        </fieldset>

        {{-- 4. Dates and periods --}}
        <fieldset class="card">
            <legend class="text-lg font-bold text-brand-navy px-1">{{ __('students.create.sections.periods') }}</legend>
            <p class="field-hint mb-4">{{ __('students.create.periods.intro') }}</p>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-form.input name="dates.starts_on" type="date" :label="__('students.create.fields.starts_on')" :hint="__('students.create.fields.dates_hint')" wire:model.blur="dates.starts_on" />
                <x-form.input name="dates.ends_on" type="date" :label="__('students.create.fields.ends_on')" wire:model.blur="dates.ends_on" />
            </div>

            <ol class="flex flex-col gap-4">
                @foreach ($periods as $i => $period)
                    <li class="border border-line rounded p-4 bg-white" wire:key="period-{{ $i }}">
                        <div class="flex flex-wrap items-center gap-3 mb-3">
                            <h3 class="text-base me-auto">{{ __('students.create.periods.number', ['n' => $i + 1]) }}</h3>
                            @if (count($periods) > 1)
                                <button type="button" class="btn btn-secondary" wire:click="removePeriod({{ $i }})">
                                    {{ __('students.create.periods.remove') }}<span class="sr-only"> {{ __('students.create.periods.number', ['n' => $i + 1]) }}</span>
                                </button>
                            @endif
                        </div>
                        <div class="grid gap-x-4 sm:grid-cols-2">
                            <x-form.input :name="'periods.'.$i.'.starts_on'" type="date" :label="__('students.create.periods.starts_on')" wire:model.blur="periods.{{ $i }}.starts_on" />
                            <x-form.input :name="'periods.'.$i.'.ends_on'" type="date" :label="__('students.create.periods.ends_on')" wire:model.blur="periods.{{ $i }}.ends_on" />
                        </div>
                        <fieldset class="mb-4">
                            <legend class="field-label">{{ __('students.create.periods.weekdays') }}</legend>
                            <div class="flex flex-wrap gap-x-4">
                                @foreach (\App\Domain\Placements\Models\PlacementPeriod::WEEKDAYS as $day)
                                    <label class="inline-flex items-center gap-2 min-h-11">
                                        <input type="checkbox" name="periods[{{ $i }}][weekdays][]" value="{{ $day }}" wire:model.change="periods.{{ $i }}.weekdays" class="size-5 accent-brand-navy">
                                        {{ __('students.weekdays.'.$day) }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="grid gap-x-4 grid-cols-2 lg:grid-cols-4">
                            <x-form.input :name="'periods.'.$i.'.slot1_start'" type="time" :label="__('students.create.periods.slot1_start')" wire:model.blur="periods.{{ $i }}.slot1_start" />
                            <x-form.input :name="'periods.'.$i.'.slot1_end'" type="time" :label="__('students.create.periods.slot1_end')" wire:model.blur="periods.{{ $i }}.slot1_end" />
                            <x-form.input :name="'periods.'.$i.'.slot2_start'" type="time" :label="__('students.create.periods.slot2_start')" wire:model.blur="periods.{{ $i }}.slot2_start" />
                            <x-form.input :name="'periods.'.$i.'.slot2_end'" type="time" :label="__('students.create.periods.slot2_end')" wire:model.blur="periods.{{ $i }}.slot2_end" />
                        </div>
                        <div class="grid gap-x-4 sm:grid-cols-2 items-end">
                            <label class="inline-flex items-center gap-2 min-h-11 mb-4">
                                <input type="checkbox" name="periods[{{ $i }}][rotating]" wire:model.change="periods.{{ $i }}.rotating" class="size-5 accent-brand-navy">
                                {{ __('students.create.periods.rotating') }}
                            </label>
                            <x-form.input :name="'periods.'.$i.'.hours_per_day'" inputmode="decimal" :label="__('students.create.periods.hours_per_day')"
                                          :hint="__('students.create.periods.hours_hint')" wire:model.blur="periods.{{ $i }}.hours_per_day" />
                        </div>
                        <p class="font-bold" aria-live="polite">
                            @if ($hours[$i] ?? null)
                                {{ trans_choice('placement_file.periods.summary', $hours[$i]->days, ['days' => $hours[$i]->days, 'hours' => format_decimal($hours[$i]->hoursPerDay, 2), 'total' => $hours[$i]->totalHours ?? '—']) }}
                            @else
                                {{ __('students.create.periods.incomplete') }}
                            @endif
                        </p>
                    </li>
                @endforeach
            </ol>
            <div class="flex flex-wrap items-center gap-3 mt-4">
                <button type="button" class="btn btn-secondary me-auto" wire:click="addPeriod">{{ __('students.create.periods.add') }}</button>
                <p class="font-bold" aria-live="polite">{{ __('placement_file.periods.total', ['hours' => $totalHours]) }}</p>
            </div>
            <p class="field-hint mt-2">{{ __('students.create.periods.holidays_hint') }}</p>
        </fieldset>

        {{-- 5. Tutor --}}
        <fieldset class="card">
            <legend class="text-lg font-bold text-brand-navy px-1">{{ __('students.create.sections.tutor') }}</legend>
            <x-placements.select name="tutorId" :label="__('tutors.fields.tutor')" :hint="__('students.create.tutor_hint')" :options="$tutorOptions"
                                 :placeholder="__('students.create.no_tutor_yet')" wire:model.change="tutorId" />
        </fieldset>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn-primary">{{ __('students.create.submit') }}</button>
            <button type="button" class="btn btn-secondary" wire:click="saveDraft">{{ __('students.create.draft.save') }}</button>
        </div>
    </form>
</div>
