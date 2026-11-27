@props(['name', 'label', 'hint' => null, 'required' => false, 'id' => null, 'rows' => 4])
{{--
    Labelled multi-line field with hint and error wired through aria-describedby (spec §10.2).
    Same contract as <x-form.input>. Pass wire:model / maxlength as normal attributes.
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
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->merge(['class' => 'field-input']) }}
              @if ($required) required aria-required="true" @endif
              @if ($error) aria-invalid="true" @endif
              @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif></textarea>
    @if ($error)
        <p id="{{ $id }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $error }}</span></p>
    @endif
</div>
