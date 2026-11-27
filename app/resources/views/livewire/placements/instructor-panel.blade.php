<section class="mb-8" aria-labelledby="instructor-title">
    <h2 id="instructor-title" class="text-xl mb-4">{{ __('placement_file.instructor.title') }}</h2>

    <div class="card">
        @if ($current)
            <dl class="grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                <dt class="font-bold">{{ __('placement_file.instructor.fields.name') }}</dt>
                <dd>{{ $current->full_name }}</dd>
                @if ($current->position)
                    <dt class="font-bold">{{ __('placement_file.instructor.fields.position') }}</dt>
                    <dd>{{ $current->position }}</dd>
                @endif
                <dt class="font-bold">{{ __('placement_file.instructor.fields.phone') }}</dt>
                <dd>@if ($current->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $current->phone) }}">{{ $current->phone }}</a>@else — @endif</dd>
                <dt class="font-bold">{{ __('placement_file.instructor.fields.email') }}</dt>
                <dd class="break-all">@if ($current->email)<a href="mailto:{{ $current->email }}">{{ $current->email }}</a>@else — @endif</dd>
            </dl>
        @else
            <p role="status">{{ __('placement_file.instructor.empty') }}</p>
        @endif

        @if ($canManage && $mode === '' && $current && ! $canEditCurrent)
            <p class="alert mt-4" role="note">{{ __('placement_file.instructor.shared_readonly') }}</p>
        @endif

        @if ($canManage && $mode === '')
            <div class="flex flex-wrap gap-3 mt-4">
                @if ($current)
                    @if ($canEditCurrent)
                        <button type="button" class="btn btn-secondary" wire:click="open('edit')">{{ __('placement_file.instructor.edit') }}</button>
                    @endif
                    <button type="button" class="btn btn-secondary" wire:click="open('change')">{{ __('placement_file.instructor.change') }}</button>
                @else
                    <button type="button" class="btn btn-primary" wire:click="open('change')">{{ __('placement_file.instructor.add') }}</button>
                @endif
            </div>
        @endif

        @if ($canManage && $mode !== '')
            <form wire:submit="save" class="mt-4 max-w-2xl" novalidate>
                <div class="alert mb-4" role="note">
                    <p class="font-bold">{{ __('placement_file.instructor.gdpr_title') }}</p>
                    <p>{{ __('placement_file.instructor.gdpr_body') }} <a href="{{ route('legal') }}">{{ __('placement_file.instructor.gdpr_link') }}</a></p>
                </div>
                <x-form.error-summary />

                @if ($mode === 'change' && $others->isNotEmpty())
                    <x-placements.select name="existingId" :label="__('placement_file.instructor.existing')" :hint="__('placement_file.instructor.existing_hint')"
                                         :options="$others->mapWithKeys(fn ($i) => [$i->id => $i->full_name])->all()" :placeholder="__('placement_file.instructor.new_person')" wire:model.live="existingId" />
                @endif

                @if ($mode === 'edit' || $existingId === '')
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <x-form.input name="form.first_name" :label="__('placement_file.instructor.fields.first_name')" wire:model="form.first_name" required autocomplete="off" />
                        <x-form.input name="form.last_names" :label="__('placement_file.instructor.fields.last_names')" wire:model="form.last_names" required autocomplete="off" />
                        <x-form.input name="form.phone" type="tel" :label="__('placement_file.instructor.fields.phone')" wire:model="form.phone" autocomplete="off" />
                        <x-form.input name="form.email" type="email" :label="__('placement_file.instructor.fields.email')" wire:model="form.email" autocomplete="off" />
                        <x-form.input name="form.position" :label="__('placement_file.instructor.fields.position')" wire:model="form.position" autocomplete="off" />
                    </div>
                @endif
                @if ($mode === 'change' && $current)
                    <p class="field-hint mb-4">{{ __('placement_file.instructor.change_hint', ['name' => $current->full_name]) }}</p>
                @endif

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                    <button type="button" class="btn btn-secondary" wire:click="close">{{ __('ui.cancel') }}</button>
                </div>
            </form>
        @endif
    </div>

    @if ($history->count() > 1)
        <h3 class="text-lg mt-6 mb-2">{{ __('placement_file.instructor.history') }}</h3>
        <ul class="flex flex-col gap-2">
            @foreach ($history as $row)
                <li class="border-b border-line pb-2" wire:key="instr-row-{{ $row->id }}">
                    <span class="font-bold">{{ $row->instructor?->full_name }}</span>:
                    {{ format_date($row->from_date) }} – {{ $row->to_date ? format_date($row->to_date) : __('tutors.panel.now') }}
                </li>
            @endforeach
        </ul>
    @endif
</section>
