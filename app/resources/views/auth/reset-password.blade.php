<x-layouts.guest :title="__('auth.reset.title')">
    <h1 class="text-2xl mb-6">{{ __('auth.reset.title') }}</h1>

    <x-form.error-summary />

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" type="email" :label="__('auth.fields.email')" :value="old('email', $request->email)" autocomplete="username" required />
        <x-form.input name="password" type="password" :label="__('auth.fields.new_password')" :hint="__('auth.password_hint', ['min' => config('dual.security.password_min_length')])" autocomplete="new-password" required />
        <x-form.input name="password_confirmation" type="password" :label="__('auth.fields.password_confirmation')" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary">{{ __('auth.reset.submit') }}</button>
    </form>
</x-layouts.guest>
