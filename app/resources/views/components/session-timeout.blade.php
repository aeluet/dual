{{-- UX-03 / SC 2.2.1: session expiry warning (resources/js/ui/session-timeout.js). --}}
<dialog id="session-timeout-dialog" class="modal" aria-labelledby="session-timeout-title" data-keepalive-url="{{ route('session.keepalive') }}">
    <div class="p-6">
        <div data-session-active>
            <h2 id="session-timeout-title" class="text-xl mb-3">{{ __('ui.session.title') }}</h2>
            <p class="mb-6">{{ __('ui.session.body', ['minutes' => config('dual.session_warning_minutes')]) }}</p>
            <div class="flex flex-wrap justify-end gap-3">
                <button type="button" class="btn btn-secondary" data-dialog-close>{{ __('ui.close') }}</button>
                <button type="button" class="btn btn-primary" data-session-extend data-dialog-initial>{{ __('ui.session.extend') }}</button>
            </div>
        </div>
        <div data-session-expired hidden>
            <h2 class="text-xl mb-3">{{ __('ui.session.expired_title') }}</h2>
            <p class="mb-6">{{ __('ui.session.expired_body') }}</p>
            <a href="{{ route('login') }}" class="btn btn-primary">{{ __('auth.login.submit') }}</a>
        </div>
    </div>
</dialog>
