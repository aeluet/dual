<x-layouts.guest :title="__('auth.confirm.title')">
    <h1 class="text-2xl mb-4">{{ __('auth.confirm.title') }}</h1>
    <p class="mb-6">{{ __('auth.confirm.intro') }}</p>

    <x-form.error-summary />

    <form method="POST" action="{{ route('password.confirm') }}" novalidate>
        @csrf
        <x-form.input name="password" type="password" :label="__('auth.fields.password')" autocomplete="current-password" required autofocus />
        <button type="submit" class="btn btn-primary">{{ __('auth.confirm.submit') }}</button>
    </form>
</x-layouts.guest>
