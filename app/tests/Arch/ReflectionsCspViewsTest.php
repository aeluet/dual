<?php

/*
| ADR-0004 for the E12 views: no <script>, no inline style, no Alpine arrow functions or
| template literals, no Livewire inline JS, no raw output of the reflection text.
*/
it('keeps the E12 reflection views CSP-safe (ADR-0004)', function () {
    $views = glob(resource_path('views/livewire/reflections/{,partials/}*.blade.php'), GLOB_BRACE) ?: [];
    expect($views)->not->toBeEmpty();

    foreach ($views as $view) {
        $code = (string) file_get_contents($view);

        expect($code)->not->toMatch('/<script\b/i', $view)
            ->not->toMatch('/\sstyle\s*=/i', $view)
            ->not->toMatch('/(x-[a-z:.-]+|@[a-z.-]+|wire:[a-z.-]+)="[^"]*(=>|`)/i', $view)
            ->not->toContain('@script')
            ->not->toContain('$js')
            ->not->toContain('{!!');
    }
});
