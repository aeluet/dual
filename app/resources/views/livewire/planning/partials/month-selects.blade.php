{{-- Optional planned month range (RF-PLA-02). Options = the months of the student's periods. --}}
<fieldset class="mb-4">
    <legend class="field-label">{{ __('plan.fields.planned') }}</legend>
    <span id="{{ $idPrefix }}-months-hint" class="field-hint">{{ __('plan.fields.planned_hint') }}</span>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach (['from' => $fromModel, 'to' => $toModel] as $which => $model)
            @php $error = $errors->first($model); @endphp
            <div>
                <label for="{{ $idPrefix }}-{{ $which }}" class="block">{{ __('plan.fields.planned_'.$which) }}</label>
                <select id="{{ $idPrefix }}-{{ $which }}" wire:model="{{ $model }}" class="field-input"
                        aria-describedby="{{ $idPrefix }}-months-hint{{ $error ? ' '.$idPrefix.'-'.$which.'-error' : '' }}"
                        @if ($error) aria-invalid="true" @endif>
                    <option value="">{{ __('plan.fields.no_month') }}</option>
                    @foreach ($months as $month)
                        <option value="{{ $month->key }}">{{ $month->longLabel() }}</option>
                    @endforeach
                </select>
                @if ($error)
                    <p id="{{ $idPrefix }}-{{ $which }}-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $error }}</span></p>
                @endif
            </div>
        @endforeach
    </div>
</fieldset>
