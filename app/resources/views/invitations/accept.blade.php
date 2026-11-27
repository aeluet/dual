<x-layouts.guest :title="__('identity.invitation.accept.title')">
    <h1 class="text-2xl mb-4">{{ __('identity.invitation.accept.title') }}</h1>

    @if ($error)
        <div class="alert alert-error" role="alert">
            <p class="font-bold mb-1">{{ __('identity.invitation.accept.invalid_title') }}</p>
            <p>{{ __($error) }}</p>
        </div>
    @else
        <p class="mb-2">{{ __('identity.invitation.accept.intro', ['email' => $maskedEmail]) }}</p>

        {{-- SEC-27 / C-9: information notice shown at activation (text pending DPO validation). --}}
        @if (($audience ?? 'staff') === 'student')
            {{-- E7: plain-language version for students, who may be under 18. --}}
            <section class="card mb-6" aria-labelledby="privacy-title">
                <h2 id="privacy-title" class="text-lg mb-2">{{ __('invitations.privacy.title') }}</h2>
                <p class="mb-2">{{ __('invitations.privacy.intro') }}</p>
                <ul class="list-disc ps-6 mb-2 space-y-1">
                    @foreach (['what', 'who', 'why', 'how_long', 'minors'] as $item)
                        <li>{{ __('invitations.privacy.items.'.$item, ['years' => config('dual.retention_years')]) }}</li>
                    @endforeach
                </ul>
                <p class="text-muted mb-2">{{ __('invitations.privacy.pending_dpo') }}</p>
                <a href="{{ route('legal') }}">{{ __('legal.link') }}</a>
            </section>
        @else
            <section class="card mb-6" aria-labelledby="privacy-title">
                <h2 id="privacy-title" class="text-lg mb-2">{{ __('legal.activation.title') }}</h2>
                <p class="mb-2">{{ __('legal.activation.body') }}</p>
                <a href="{{ route('legal') }}">{{ __('legal.link') }}</a>
            </section>
        @endif

        <x-form.error-summary />

        <form method="POST" action="{{ $action }}" novalidate>
            @csrf
            <x-form.input name="password" type="password" :label="__('auth.fields.new_password')" :hint="__('auth.password_hint', ['min' => config('dual.security.password_min_length')])" autocomplete="new-password" required autofocus />
            <x-form.input name="password_confirmation" type="password" :label="__('auth.fields.password_confirmation')" autocomplete="new-password" required />
            <button type="submit" class="btn btn-primary">{{ __('identity.invitation.accept.submit') }}</button>
        </form>
    @endif
</x-layouts.guest>
