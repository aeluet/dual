<div>
    <h1 class="text-2xl mb-4">{{ __('digest.preferences.title') }}</h1>

    <form wire:submit="save" class="card max-w-2xl" data-digest-preferences>
        <fieldset>
            <legend class="text-lg font-bold mb-2">{{ __('digest.preferences.legend') }}</legend>
            <div class="flex items-start gap-2 min-h-11">
                <input type="checkbox" id="weekly-digest" wire:model="weeklyDigest" class="size-5 mt-1 accent-brand-navy" aria-describedby="weekly-digest-hint">
                <label for="weekly-digest">{{ __('digest.preferences.weekly_digest') }}</label>
            </div>
            <p id="weekly-digest-hint" class="text-sm text-muted mt-1">{{ __('digest.preferences.weekly_digest_hint', ['day' => $day, 'time' => $time]) }}</p>
            <p class="text-sm text-muted mt-2">{{ __('digest.preferences.reminders_note') }}</p>
        </fieldset>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">{{ __('digest.preferences.save') }}</button>
        </div>
    </form>
</div>
