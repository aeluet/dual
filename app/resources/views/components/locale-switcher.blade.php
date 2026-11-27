{{-- Persistent language selector (UX-11). Each option is marked with its own lang (SC 3.1.2). --}}
<form method="POST" action="{{ route('locale.update') }}" {{ $attributes->merge(['class' => 'flex items-center gap-1']) }}>
    @csrf
    <span class="sr-only">{{ __('ui.language') }}</span>
    @foreach (config('dual.locales') as $code)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                @class(['btn btn-link min-h-11 text-sm', 'font-bold no-underline text-brand-navy' => app()->getLocale() === $code])
                aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">
            {{ __('ui.locales.'.$code) }}
        </button>
    @endforeach
</form>
