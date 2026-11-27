<x-layouts.guest :title="__('auth.two_factor.challenge_title')">
    <h1 class="text-2xl mb-4">{{ __('auth.two_factor.challenge_title') }}</h1>
    <p class="mb-6">{{ __('auth.two_factor.challenge_intro') }}</p>

    <x-form.error-summary />

    <form method="POST" action="{{ route('two-factor.login') }}" novalidate class="mb-8">
        @csrf
        <x-form.input name="code" :label="__('auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <button type="submit" class="btn btn-primary">{{ __('auth.two_factor.verify') }}</button>
    </form>

    <details>
        <summary class="cursor-pointer font-bold text-brand-navy min-h-11">{{ __('auth.two_factor.use_recovery') }}</summary>
        <form method="POST" action="{{ route('two-factor.login') }}" novalidate class="mt-4">
            @csrf
            <x-form.input name="recovery_code" :label="__('auth.two_factor.recovery_code')" autocomplete="one-time-code" />
            <button type="submit" class="btn btn-secondary">{{ __('auth.two_factor.verify') }}</button>
        </form>
    </details>
</x-layouts.guest>
