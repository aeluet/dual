<section class="mb-8" aria-labelledby="details-title">
    <div class="flex flex-wrap items-center gap-3 mb-4">
        <h2 id="details-title" class="text-xl me-auto">{{ __('placement_file.sections.details') }}</h2>
        @if ($canEdit && ! $editing)
            <button type="button" class="btn btn-secondary" wire:click="edit">{{ __('placement_file.edit') }}</button>
        @endif
    </div>

    @if (! $editing)
        @php($s = $placement->student)
        <div class="grid gap-6 md:grid-cols-2">
            <div class="card">
                <h3 class="text-lg mb-3">{{ __('placement_file.sections.student') }}</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                    <dt class="font-bold">{{ __('placement_file.fields.student.dni') }}</dt>
                    <dd>{{ $s->dni }} @include('livewire.placements.partials.imported', ['field' => 'dni'])</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.student.name') }}</dt>
                    <dd>{{ $s->full_name }} @include('livewire.placements.partials.imported', ['field' => 'first_name'])</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.student.sex') }}</dt>
                    <dd>{{ $s->sex ? __('students.sex.'.$s->sex) : '—' }}</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.student.email') }}</dt>
                    <dd class="break-all">{{ $s->email ?? '—' }}</dd>
                </dl>
            </div>
            <div class="card">
                <h3 class="text-lg mb-3">{{ __('placement_file.sections.company') }}</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                    <dt class="font-bold">{{ __('placement_file.fields.company.name') }}</dt>
                    <dd>{{ $placement->company?->name ?? '—' }} @include('livewire.placements.partials.imported', ['field' => 'company_id'])</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.company.cif') }}</dt>
                    <dd>{{ $placement->company?->cif ?? '—' }}</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.company.territory') }}</dt>
                    <dd>{{ $placement->company?->territory ?? '—' }}</dd>
                </dl>
            </div>
            <div class="card md:col-span-2">
                <h3 class="text-lg mb-3">{{ __('placement_file.sections.placement') }}</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] lg:grid-cols-[auto_1fr_auto_1fr] gap-x-4 gap-y-2">
                    <dt class="font-bold">{{ __('placement_file.fields.file.cycle') }}</dt>
                    <dd lang="eu">{{ $placement->cycle->code }} · {{ $placement->cycle->name_eu }}</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.file.year') }}</dt>
                    <dd>{{ $placement->academicYear->code }}</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.file.modality') }}</dt>
                    <dd>{{ $placement->modality->label() }}</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.file.contract_type') }}</dt>
                    <dd>{{ $placement->contract_type?->label() ?? '—' }} @include('livewire.placements.partials.imported', ['field' => 'contract_type'])</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.file.dates') }}</dt>
                    <dd>{{ format_date($placement->starts_on) ?: '—' }} – {{ format_date($placement->ends_on) ?: '—' }} @include('livewire.placements.partials.imported', ['field' => 'starts_on'])</dd>
                    <dt class="font-bold">{{ __('placement_file.fields.file.source') }}</dt>
                    <dd>{{ $placement->source->label() }}</dd>
                    @if ($placement->withdrawn_on)
                        <dt class="font-bold">{{ __('placement_file.fields.file.withdrawn_on') }}</dt>
                        <dd>{{ format_date($placement->withdrawn_on) }} · {{ $placement->withdrawal_reason }}</dd>
                    @endif
                </dl>
                @if (! empty($placement->imported_fields))
                    <p class="field-hint mt-3"><x-icon name="info" class="size-4 inline" /> {{ __('placement_file.imported_hint') }}</p>
                @endif
            </div>
        </div>

        <div class="mt-6">
            <h3 class="text-lg mb-3">{{ __('placement_file.sections.periods') }}</h3>
            @if ($placement->periods->isEmpty())
                <p class="card" role="status">{{ __('placement_file.periods.empty') }}</p>
            @else
                <ul class="grid gap-3 md:grid-cols-2">
                    @foreach ($placement->periods as $period)
                        <li class="card" wire:key="period-{{ $period->id }}">
                            <p class="font-bold">{{ format_date($period->starts_on) }} – {{ format_date($period->ends_on) }}</p>
                            <p>{{ __('placement_file.periods.weekdays') }}: {{ collect($period->weekdays)->map(fn ($d) => __('students.weekdays.'.$d))->join(', ') }}</p>
                            @if ($period->slot1_start)
                                <p>{{ __('placement_file.periods.slots') }}: {{ substr($period->slot1_start, 0, 5) }}–{{ substr((string) $period->slot1_end, 0, 5) }}@if ($period->slot2_start), {{ substr($period->slot2_start, 0, 5) }}–{{ substr((string) $period->slot2_end, 0, 5) }}@endif</p>
                            @endif
                            @if ($period->rotating_shifts)<p>{{ __('students.create.periods.rotating') }}</p>@endif
                            <p>{{ trans_choice('placement_file.periods.summary', (int) $period->days, ['days' => (int) $period->days, 'hours' => format_decimal($period->hours_per_day, 2), 'total' => $period->total_hours ?? '—']) }}</p>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 font-bold">{{ __('placement_file.periods.total', ['hours' => $placement->periods->sum('total_hours')]) }}</p>
            @endif
        </div>
    @else
        <x-form.error-summary />
        <form wire:submit="save" novalidate class="grid gap-6">
            <fieldset class="card">
                <legend class="text-lg font-bold text-brand-navy px-1">{{ __('placement_file.sections.student') }}</legend>
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <x-form.input name="student.first_name" :label="__('placement_file.fields.student.first_name')" wire:model="student.first_name" required autocomplete="off"
                                  :hint="$placement->isFieldImported('first_name') ? __('placement_file.imported_hint') : null" />
                    <x-form.input name="student.last_name_1" :label="__('placement_file.fields.student.last_name_1')" wire:model="student.last_name_1" required autocomplete="off"
                                  :hint="$placement->isFieldImported('last_name_1') ? __('placement_file.imported_hint') : null" />
                    <x-form.input name="student.last_name_2" :label="__('placement_file.fields.student.last_name_2')" wire:model="student.last_name_2" autocomplete="off" />
                    <x-placements.select name="student.sex" :label="__('placement_file.fields.student.sex')" :options="__('students.sex')" :placeholder="'—'" wire:model="student.sex" />
                    @if ($canEmail)
                        <x-form.input name="student.email" type="email" :label="__('placement_file.fields.student.email')" wire:model="student.email" autocomplete="off"
                                      :hint="__('placement_file.email_hint')" />
                    @endif
                </div>
            </fieldset>

            <fieldset class="card">
                <legend class="text-lg font-bold text-brand-navy px-1">{{ __('placement_file.sections.company') }}</legend>
                <p class="mb-3">{{ __('placement_file.company_current', ['name' => $company['name'] ?? '—']) }}
                    @include('livewire.placements.partials.imported', ['field' => 'company_id'])</p>
                @if ($canChangeCompany)
                    <x-form.input name="companySearch" type="search" :label="__('students.create.company.search')" :hint="__('students.create.company.search_hint')"
                                  wire:model.live.debounce.300ms="companySearch" autocomplete="off" />
                    @include('livewire.placements.partials.company-results', ['results' => $companyResults])
                @endif
                @if ($canUpdateCompany)
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <x-form.input name="company.name" :label="__('placement_file.fields.company.name')" wire:model="company.name" required :hint="__('placement_file.company_shared_hint')" />
                        <x-form.input name="company.territory" :label="__('placement_file.fields.company.territory')" wire:model="company.territory" />
                    </div>
                @else
                    <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-2 mb-3">
                        <dt class="font-bold">{{ __('placement_file.fields.company.territory') }}</dt>
                        <dd>{{ $company['territory'] ?? '—' }}</dd>
                    </dl>
                    <p class="alert" role="note">{{ __('placement_file.company_shared_readonly') }}</p>
                @endif
            </fieldset>

            <fieldset class="card">
                <legend class="text-lg font-bold text-brand-navy px-1">{{ __('placement_file.sections.placement') }}</legend>
                <div class="grid gap-x-4 sm:grid-cols-2">
                    @if ($canModality)
                        <x-placements.select name="file.modality" :label="__('placement_file.fields.file.modality')" :options="\App\Domain\Placements\Enums\Modality::options()" wire:model="file.modality" required />
                    @endif
                    <x-placements.select name="file.contract_type" :label="__('placement_file.fields.file.contract_type')" :options="\App\Domain\Placements\Enums\ContractType::options()" :placeholder="'—'" wire:model="file.contract_type" />
                    <x-form.input name="file.starts_on" type="date" :label="__('placement_file.fields.file.starts_on')" wire:model="file.starts_on" required
                                  :hint="$placement->isFieldImported('starts_on') ? __('placement_file.imported_hint') : null" />
                    <x-form.input name="file.ends_on" type="date" :label="__('placement_file.fields.file.ends_on')" wire:model="file.ends_on" required />
                    <x-form.input name="file.withdrawn_on" type="date" :label="__('placement_file.fields.file.withdrawn_on')" wire:model="file.withdrawn_on" :hint="__('placement_file.withdrawn_hint')" />
                    <x-form.input name="file.withdrawal_reason" :label="__('placement_file.fields.file.withdrawal_reason')" wire:model="file.withdrawal_reason" />
                </div>
            </fieldset>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                <button type="button" class="btn btn-secondary" wire:click="cancel">{{ __('ui.cancel') }}</button>
            </div>
        </form>
    @endif
</section>
