@props(['name', 'label', 'options' => [], 'placeholder' => null, 'hint' => null, 'required' => false, 'id' => null])
{{--
    Labelled <select> with hint and error (spec §10.2). E5/E6 only (placements/tutors screens).
    $options: value => label. Pass wire:model as a normal attribute.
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
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'field-input']) }}
            @if ($required) required aria-required="true" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
    @if ($error)
        <p id="{{ $id }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $error }}</span></p>
    @endif
</div>
