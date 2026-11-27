{{-- Per-row decision (RF-IMP-05/07/10, RF-CAL-03). Only the choices that make sense for the row. --}}
@php
    use App\Domain\Imports\Enums\ImportRowAction;
    use App\Domain\Imports\Enums\ImportRowResolution;
    $allowed = \App\Domain\Imports\Actions\ResolveImportRow::allowed($row);
    $label = $row->payload['display']['name'] ?? ($row->payload['data']['student_name'] ?? __('imports.preview.col.row').' '.$row->row_no);
    $needsAlias = $row->payload['flags']['needs_alias'] ?? null;
@endphp
<div class="flex flex-col gap-2 items-start">
    @if ($row->resolution !== null)
        <button type="button" class="btn btn-link" wire:click="resolve({{ $row->id }}, '')">
            {{ __('imports.preview.undo') }}<span class="sr-only">: {{ $label }}</span>
        </button>
    @else
        @if ($row->action === ImportRowAction::PendingMatch)
            @php $selectId = 'match-'.$row->id; $err = $errors->first('matchChoice.'.$row->id); @endphp
            @if ($options === [])
                <p class="text-sm">{{ __('import_calendar.preview.no_options') }}</p>
            @else
                <label for="{{ $selectId }}" class="field-label text-sm">{{ __('import_calendar.preview.choose') }}</label>
                <select id="{{ $selectId }}" class="field-input" wire:model="matchChoice.{{ $row->id }}" @if ($err) aria-invalid="true" aria-describedby="{{ $selectId }}-error" @endif>
                    <option value="">{{ __('import_calendar.preview.choose_placeholder') }}</option>
                    @foreach ($options as $id => $text)
                        <option value="{{ $id }}">{{ $text }}</option>
                    @endforeach
                </select>
                @if ($err)<p id="{{ $selectId }}-error" class="field-error">{{ $err }}</p>@endif
                <button type="button" class="btn btn-secondary" wire:click="match({{ $row->id }})">
                    {{ __('imports.row_resolutions.match') }}<span class="sr-only">: {{ $label }}</span>
                </button>
            @endif
        @endif

        @foreach ([ImportRowResolution::Update, ImportRowResolution::Link, ImportRowResolution::Discard] as $resolution)
            @if (in_array($resolution, $allowed, true) && $row->action !== ImportRowAction::Unchanged)
                <button type="button" wire:click="resolve({{ $row->id }}, '{{ $resolution->value }}')"
                        @class(['btn', 'btn-secondary' => $resolution !== ImportRowResolution::Discard, 'btn-link' => $resolution === ImportRowResolution::Discard])>
                    {{ __('imports.preview.resolve.'.$resolution->value) }}<span class="sr-only">: {{ $label }}</span>
                </button>
            @endif
        @endforeach

        @if ($needsAlias && $cycles->isNotEmpty())
            @php $aliasId = 'alias-'.$row->id; $aerr = $errors->first('aliasCycle.'.$row->id); @endphp
            <label for="{{ $aliasId }}" class="field-label text-sm">{{ __('imports.preview.alias_label', ['name' => $needsAlias]) }}</label>
            <select id="{{ $aliasId }}" class="field-input" wire:model="aliasCycle.{{ $row->id }}" @if ($aerr) aria-invalid="true" aria-describedby="{{ $aliasId }}-error" @endif>
                <option value="">{{ __('imports.preview.alias_placeholder') }}</option>
                @foreach ($cycles as $cycle)
                    <option value="{{ $cycle->id }}" lang="eu">{{ $cycle->code }} · {{ $cycle->name_eu }}</option>
                @endforeach
            </select>
            @if ($aerr)<p id="{{ $aliasId }}-error" class="field-error">{{ $aerr }}</p>@endif
            <button type="button" class="btn btn-secondary" wire:click="createAlias({{ $row->id }})">{{ __('imports.preview.alias_create') }}</button>
        @endif
    @endif
</div>
