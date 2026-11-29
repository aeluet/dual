<x-layouts.guest :title="__('auth.login.title')">
    <h1 class="text-2xl mb-6">{{ __('auth.login.title') }}</h1>

    <x-form.error-summary />

    {{-- SC 3.3.8: no cognitive test, pasting and password managers allowed. --}}
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" :label="__('auth.fields.email')" :value="old('email')" autocomplete="username" required autofocus />
        <x-form.input name="password" type="password" :label="__('auth.fields.password')" autocomplete="current-password" required />

        {{-- No "remember me" (SEC-03, ADR-0017): sessions end after 120 min of inactivity. --}}

        <div class="flex flex-wrap items-center justify-between gap-4">
            <button type="submit" class="btn btn-primary">{{ __('auth.login.submit') }}</button>
            <a href="{{ route('password.request') }}">{{ __('auth.login.forgot') }}</a>
        </div>
    </form>

    @include('auth.partials.sso-button')
</x-layouts.guest>
