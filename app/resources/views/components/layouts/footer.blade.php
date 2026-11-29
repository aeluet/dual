{{--
    SEC-27: legal notice reachable from every page.
    Institutional footer (spec §11.3): Eusko Jaurlaritza + FP Euskadi. No CC licence: this is
    management software with personal data, not course material.
--}}
<footer class="border-t border-line mt-8">
    <div class="mx-auto max-w-7xl px-4 py-6 flex flex-col md:flex-row gap-4 md:items-center md:justify-between text-sm text-muted">
        <div class="flex flex-wrap items-center gap-4">
            <img src="{{ asset('images/brand/eusko-jaurlaritza.png') }}" alt="{{ __('ui.footer.eusko_jaurlaritza') }}" class="h-10 w-auto">
            <img src="{{ asset('images/brand/fp-euskadi.png') }}" alt="{{ __('ui.footer.fp_euskadi') }}" class="h-12 w-auto">
        </div>
        <p>{{ __('ui.footer.institution') }}</p>
        <ul class="flex flex-wrap gap-4">
            <li><a href="{{ route('legal') }}">{{ __('legal.link') }}</a></li>
        </ul>
    </div>
</footer>
