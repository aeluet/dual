{{-- S0-7 sample page (local only): buttons, fields, StatusChip, focus. To be reviewed by the image manager (C-1…C-5). --}}
<x-layouts.app title="Styleguide">
    <p class="eyebrow mb-1">{{ __('dev.styleguide.eyebrow') }}</p>
    <h1 class="text-3xl mb-6">{{ __('dev.styleguide.title') }}</h1>

    <section class="mb-8" aria-labelledby="sg-colours">
        <h2 id="sg-colours" class="text-xl mb-3">{{ __('dev.styleguide.colours') }}</h2>
        <ul class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach (['brand-navy' => 'bg-brand-navy text-white', 'brand-cyan' => 'bg-brand-cyan text-brand-navy', 'brand-cyan-text' => 'bg-brand-cyan-text text-white', 'ink' => 'bg-ink text-white', 'muted' => 'bg-muted text-white', 'light' => 'bg-light text-ink', 'bad' => 'bg-bad text-white', 'good-text' => 'bg-good-text text-white', 'warn' => 'bg-warn text-white'] as $token => $classes)
                <li class="rounded p-3 {{ $classes }}"><span class="font-bold">{{ $token }}</span></li>
            @endforeach
        </ul>
    </section>

    <section class="mb-8" aria-labelledby="sg-buttons">
        <h2 id="sg-buttons" class="text-xl mb-3">{{ __('dev.styleguide.buttons') }}</h2>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="btn btn-primary">{{ __('ui.save') }}</button>
            <button type="button" class="btn btn-secondary">{{ __('ui.cancel') }}</button>
            <button type="button" class="btn btn-danger">{{ __('ui.delete') }}</button>
            <button type="button" class="btn btn-link">{{ __('ui.more') }}</button>
            <button type="button" class="btn btn-primary" disabled>{{ __('ui.disabled') }}</button>
            <button type="button" class="btn btn-secondary" aria-label="{{ __('ui.close') }}"><x-icon name="close" /></button>
        </div>
    </section>

    <section class="mb-8 max-w-xl" aria-labelledby="sg-fields">
        <h2 id="sg-fields" class="text-xl mb-3">{{ __('dev.styleguide.fields') }}</h2>
        <x-form.input name="sg_name" :label="__('identity.staff.fields.name')" :hint="__('dev.styleguide.hint')" required />
        <div class="mb-4">
            <label for="sg-email" class="field-label">{{ __('auth.fields.email') }}</label>
            <input id="sg-email" type="email" class="field-input" value="ez-da-emaila" aria-invalid="true" aria-describedby="sg-email-error">
            <p id="sg-email-error" class="field-error"><x-icon name="exclamation" class="size-4 mt-0.5" /><span>{{ __('validation.email', ['attribute' => __('auth.fields.email')]) }}</span></p>
        </div>
        <div class="mb-4">
            <label for="sg-select" class="field-label">{{ __('dev.styleguide.select') }}</label>
            <select id="sg-select" class="field-input"><option>WAG</option><option>MEK</option></select>
        </div>
    </section>

    <section class="mb-8" aria-labelledby="sg-chips">
        <h2 id="sg-chips" class="text-xl mb-3">StatusChip</h2>
        <div class="flex flex-wrap gap-3 mb-3">
            <x-status-chip variant="bad" icon="exclamation" :label="__('dev.styleguide.task_overdue')" />
            <x-status-chip variant="warn" icon="clock" :label="__('dev.styleguide.task_due_soon')" />
            <x-status-chip variant="navy" icon="calendar" :label="__('dev.styleguide.task_this_week')" />
            <x-status-chip variant="muted" icon="flag" :label="__('dev.styleguide.task_with_margin')" />
            <x-status-chip variant="good" icon="check-circle" :label="__('dev.styleguide.task_done')" />
        </div>
        <div class="flex flex-wrap gap-3">
            @foreach (\App\Domain\Placements\Enums\PlacementStatus::cases() as $status)
                <x-status-chip :status="$status" />
            @endforeach
        </div>
    </section>

    <section class="mb-8" aria-labelledby="sg-focus">
        <h2 id="sg-focus" class="text-xl mb-3">{{ __('dev.styleguide.focus') }}</h2>
        <p class="mb-3">{{ __('dev.styleguide.focus_intro') }}</p>
        <div class="flex flex-wrap gap-3 items-center">
            <a href="#sg-focus">{{ __('dev.styleguide.link') }}</a>
            <button type="button" class="btn btn-primary">{{ __('ui.save') }}</button>
            <input type="checkbox" id="sg-check" class="size-5 accent-brand-navy"><label for="sg-check">{{ __('dev.styleguide.checkbox') }}</label>
        </div>
    </section>

    <section class="mb-8" aria-labelledby="sg-tabs">
        <h2 id="sg-tabs" class="text-xl mb-3">Tabs</h2>
        <x-tabs id="sg" :tabs="['one' => __('dev.styleguide.tab_one'), 'two' => __('dev.styleguide.tab_two')]" active="one" :label="__('dev.styleguide.tabs_label')">
            <x-tabs.panel tabs="sg" name="one" :active="true"><p>{{ __('dev.styleguide.tab_one') }}</p></x-tabs.panel>
            <x-tabs.panel tabs="sg" name="two"><p lang="eu">IE1. Markatzeko lengoaien ezaugarriak ezagutzen ditu.</p></x-tabs.panel>
        </x-tabs>
    </section>

    <section class="mb-8 card max-w-xl" aria-labelledby="sg-type">
        <h2 id="sg-type" class="text-xl mb-3">{{ __('dev.styleguide.typography') }}</h2>
        <p class="mb-2">Calibri, Carlito, "Segoe UI", Arial — 16px. {{ format_date(now()) }} · {{ format_decimal(7.8) }}</p>
        <p class="text-sm text-muted">14px muted. <code class="font-mono">Consolas</code></p>
    </section>
</x-layouts.app>
