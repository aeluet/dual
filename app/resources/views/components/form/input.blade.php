@props(['name', 'label', 'type' => 'text', 'hint' => null, 'required' => false, 'id' => null])
{{--
    Labelled field with hint and error wired through aria-describedby (spec §10.2).
    Pass wire:model / value / autocomplete as normal attributes.
--}}
@php
    $id ??= 'f-'.str_replace(['.', '[', ']'], '-', $name);
    $error = $errors->first($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="mb-4">
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($required)<span class="text-bad" aria-hidden="true">*</span><span class="sr-only">{{ __('ui.required') }}</span>@endif
    </label>
    @if ($hint)<span id="{{ $id }}-hint" class="field-hint">{{ $hint }}</span>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           {{ $attributes->merge(['class' => 'field-input']) }}
           @if ($required) required aria-required="true" @endif
           @if ($error) aria-invalid="true" @endif
           @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
    @if ($error)
        <p id="{{ $id }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $error }}</span></p>
    @endif
</div>
