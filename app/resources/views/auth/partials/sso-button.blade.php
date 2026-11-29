{{-- E16 · RF-AUT-09: only when SSO is enabled (dual.features.sso + allowed domain, ADR-0022). --}}
@if (\App\Domain\Identity\Sso\SsoProviderFactory::enabled())
    <div class="mt-8 pt-6 border-t border-line" data-sso>
        <p class="mb-3 text-muted">{{ __('sso.or') }}</p>
        <a href="{{ route('sso.redirect') }}" class="btn btn-secondary w-full sm:w-auto">
            <x-icon name="shield" />{{ __('sso.button.'.\App\Domain\Identity\Sso\SsoProviderFactory::provider()) }}
        </a>
        <p class="text-sm text-muted mt-2">{{ __('sso.hint', ['domain' => \App\Domain\Identity\Sso\SsoProviderFactory::allowedDomain()]) }}</p>
    </div>
@endif
