@php $cycleError = $errors->first('cycleId'); @endphp
<div class="mb-4">
    <label for="import-cycle" class="field-label">
        {{ __('catalog.import.cycle') }}
        <span class="text-bad" aria-hidden="true">*</span><span class="sr-only">{{ __('ui.required') }}</span>
    </label>
    <span id="import-cycle-hint" class="field-hint">{{ __('catalog.import.cycle_hint') }}</span>
    <select id="import-cycle" class="field-input" wire:model="cycleId" required aria-required="true"
            aria-describedby="import-cycle-hint{{ $cycleError ? ' import-cycle-error' : '' }}" @if ($cycleError) aria-invalid="true" @endif>
        <option value="">{{ __('catalog.import.cycle_placeholder') }}</option>
        @foreach ($cycles as $cycle)
            <option value="{{ $cycle->id }}">{{ $cycle->code }} · {{ $cycle->name_eu }}</option>
        @endforeach
    </select>
    @if ($cycleError)
        <p id="import-cycle-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $cycleError }}</span></p>
    @endif
    @if ($deduced)
        <p class="field-hint mt-1" role="status">{{ __('catalog.import.deduced') }}</p>
    @endif
</div>
