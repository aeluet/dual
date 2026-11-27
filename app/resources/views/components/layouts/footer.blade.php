{{-- SEC-27: legal notice reachable from every page. Institutional footer (spec §11.3). --}}
<footer class="border-t border-line mt-8">
    <div class="mx-auto max-w-7xl px-4 py-6 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between text-sm text-muted">
        <p>{{ __('ui.footer.institution') }}</p>
        <ul class="flex flex-wrap gap-4">
            <li><a href="{{ route('legal') }}">{{ __('legal.link') }}</a></li>
        </ul>
    </div>
</footer>
