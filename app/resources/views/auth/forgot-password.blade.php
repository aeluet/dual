<x-layouts.guest :title="__('auth.forgot.title')">
    <h1 class="text-2xl mb-4">{{ __('auth.forgot.title') }}</h1>
    <p class="mb-6">{{ __('auth.forgot.intro') }}</p>

    <x-form.error-summary />

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" :label="__('auth.fields.email')" :value="old('email')" autocomplete="username" required autofocus />
        <div class="flex flex-wrap items-center justify-between gap-4">
            <button type="submit" class="btn btn-primary">{{ __('auth.forgot.submit') }}</button>
            <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
        </div>
    </form>
</x-layouts.guest>
