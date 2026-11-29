<div>
    <nav aria-label="{{ __('reflections.form.breadcrumb') }}" class="mb-2">
        <a href="{{ route('student.reflections.index') }}" class="inline-flex items-center gap-1"><x-icon name="arrow-left" class="size-4" />{{ __('reflections.index.title') }}</a>
    </nav>

    <header class="flex flex-wrap items-center gap-3 mb-4">
        <h1 class="text-2xl me-auto">{{ __('reflections.form.title', ['month' => $monthLabel]) }}</h1>
        <x-status-chip :status="$state" />
        @if ($deadlineState)
            <x-status-chip :status="$deadlineState" />
        @endif
    </header>

    @if ($editable)
        <p class="mb-2">{{ __('reflections.form.intro') }}</p>
        <p class="field-hint mb-6">{{ __('reflections.form.deadline', ['date' => format_date($deadline)]) }}</p>

        <form wire:submit="submit" novalidate aria-label="{{ __('reflections.form.title', ['month' => $monthLabel]) }}" class="max-w-2xl">
            <x-form.error-summary />

            @foreach ($questions as $question)
                <x-form.textarea :name="$question" :label="__('reflections.fields.'.$question)" :hint="__('reflections.hints.'.$question)"
                                 :required="true" rows="5" wire:model="{{ $question }}" maxlength="{{ $textMax }}" />
            @endforeach

            <fieldset class="mb-4" @if ($errors->has('rating')) aria-describedby="f-rating-error" @endif>
                <legend class="field-label">
                    {{ __('reflections.fields.rating') }}
                    <span class="text-bad" aria-hidden="true">*</span><span class="sr-only">{{ __('ui.required') }}</span>
                </legend>
                <span class="field-hint">{{ __('reflections.hints.rating') }}</span>
                <div class="flex flex-col gap-1 sm:flex-row sm:flex-wrap sm:gap-x-6">
                    @foreach ($ratings as $value)
                        <div class="flex items-center gap-2 min-h-11">
                            <input type="radio" id="f-rating-{{ $value }}" name="rating" value="{{ $value }}" wire:model="rating" class="size-5 accent-brand-navy">
                            <label for="f-rating-{{ $value }}">{{ __('reflections.ratings.'.$value) }}</label>
                        </div>
                    @endforeach
                </div>
                @error('rating')
                    <p id="f-rating-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ $message }}</span></p>
                @enderror
            </fieldset>

            <fieldset class="mb-6" aria-describedby="f-wants_meeting-hint">
                <legend class="field-label">{{ __('reflections.fields.wants_meeting') }}</legend>
                <span id="f-wants_meeting-hint" class="field-hint">{{ __('reflections.hints.wants_meeting') }}</span>
                <div class="flex flex-col gap-1 sm:flex-row sm:gap-x-6">
                    @foreach (['no', 'yes'] as $value)
                        <div class="flex items-center gap-2 min-h-11">
                            <input type="radio" id="f-wants_meeting-{{ $value }}" name="wants_meeting" value="{{ $value }}" wire:model="wants_meeting" class="size-5 accent-brand-navy">
                            <label for="f-wants_meeting-{{ $value }}">{{ __('reflections.answers.'.$value) }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                @if ($reflection?->isSubmitted())
                    <button type="submit" class="btn btn-primary">{{ __('reflections.form.update') }}</button>
                @else
                    <button type="button" class="btn btn-secondary" wire:click="saveDraft">{{ __('reflections.form.save_draft') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('reflections.form.submit') }}</button>
                @endif
            </div>
            @if ($reflection?->isSubmitted())
                <p class="field-hint mt-3">{{ __('reflections.form.submitted_on', ['date' => format_datetime($reflection->submitted_at)]) }}</p>
            @endif
        </form>
    @else
        <p class="card mb-6" role="status">{{ $reflection?->isSubmitted() ? __('reflections.form.read_only') : __('reflections.form.not_open_'.$state->value) }}</p>
        @if ($reflection?->isSubmitted())
            @include('livewire.reflections.partials.answers', ['reflection' => $reflection, 'headingLevel' => 2])
        @endif
    @endif

    @if ($reflection?->isSubmitted() && $reflection->tutor_comment)
        <section class="card mt-6" aria-labelledby="reflection-comment-title">
            <h2 id="reflection-comment-title" class="text-lg mb-2">{{ __('reflections.comment.title') }}</h2>
            <p class="whitespace-pre-line break-words">{{ $reflection->tutor_comment }}</p>
        </section>
    @endif
</div>
