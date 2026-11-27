<x-layouts.app :title="__('auth.two_factor.setup_title')">
    <div class="max-w-2xl">
        <h1 class="text-2xl mb-4">{{ __('auth.two_factor.setup_title') }}</h1>

        @if ($required)
            <div class="alert mb-6" role="note"><p>{{ __('auth.two_factor.required') }}</p></div>
        @endif

        <x-form.error-summary />

        @if (! $enabled)
            <p class="mb-6">{{ __('auth.two_factor.setup_intro') }}</p>
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="shield" />{{ __('auth.two_factor.enable') }}</button>
            </form>
        @elseif (! $confirmed)
            <ol class="list-decimal ps-5 space-y-2 mb-6">
                <li>{{ __('auth.two_factor.step_scan') }}</li>
                <li>{{ __('auth.two_factor.step_code') }}</li>
            </ol>
            <div class="card mb-6 flex flex-col sm:flex-row gap-6 items-start">
                {{-- QR as a data: image (img-src 'self' data:) — no raw SVG output in Blade. --}}
                <img src="data:image/svg+xml;base64,{{ $qrCode }}" alt="{{ __('auth.two_factor.qr_alt') }}" class="bg-white p-2 size-48">
                <div>
                    <p class="font-bold">{{ __('auth.two_factor.setup_key') }}</p>
                    <p class="font-mono break-all">{{ $setupKey }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('two-factor.confirm') }}" novalidate>
                @csrf
                <x-form.input name="code" :label="__('auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" required autofocus />
                <button type="submit" class="btn btn-primary">{{ __('auth.two_factor.confirm') }}</button>
            </form>
        @else
            <p class="mb-4"><x-status-chip variant="good" icon="check-circle" :label="__('auth.two_factor.active')" /></p>

            @if ($recoveryCodes !== [])
                <div class="card mb-6">
                    <h2 class="text-lg mb-2">{{ __('auth.two_factor.recovery_title') }}</h2>
                    <p class="mb-3">{{ __('auth.two_factor.recovery_intro') }}</p>
                    <ul class="font-mono grid sm:grid-cols-2 gap-1">
                        @foreach ($recoveryCodes as $code)
                            <li>{{ $code }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('two-factor.recovery-codes') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">{{ __('auth.two_factor.regenerate') }}</button>
                </form>
                @unless ($required)
                    <form method="POST" action="{{ route('two-factor.disable') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary">{{ __('auth.two_factor.disable') }}</button>
                    </form>
                @endunless
                <a href="{{ route('home') }}" class="btn btn-primary">{{ __('auth.two_factor.continue') }}</a>
            </div>
        @endif
    </div>
</x-layouts.app>
