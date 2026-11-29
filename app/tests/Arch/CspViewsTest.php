<?php

/*
| ADR-0004 for the E7/E8 views: no <script>, no inline style, no Alpine arrow functions or
| template literals, no Livewire inline JS.
*/
it('keeps the E7/E8 views CSP-safe (ADR-0004)', function () {
    $views = [
        'livewire/student-access/button.blade.php',
        'livewire/student-access/bulk-send.blade.php',
        'livewire/documents/panel.blade.php',
        'livewire/tasks/my-tasks.blade.php',
        'livewire/tasks/admin-overview.blade.php',
        'tasks/partials/next-task.blade.php',
        'dev/placement-widgets.blade.php',
        'invitations/accept.blade.php',
        // E9 / E10
        'livewire/follow-ups/panel.blade.php',
        'components/form/textarea.blade.php',
        'home.blade.php',
        'errors/minimal.blade.php',
        'livewire/dashboard/tutor-home.blade.php',
        'livewire/dashboard/student-home.blade.php',
        'livewire/dashboard/admin-home.blade.php',
        // E11
        'livewire/planning/editor.blade.php',
        'livewire/planning/plan-tab.blade.php',
        'livewire/planning/partials/month-selects.blade.php',
        'planning/partials/matrix.blade.php',
    ];

    foreach ($views as $view) {
        $code = (string) file_get_contents(resource_path('views/'.$view));

        expect($code)->not->toMatch('/<script\b/i', $view)
            ->not->toMatch('/\sstyle\s*=/i', $view)
            ->not->toMatch('/(x-[a-z:.-]+|@[a-z.-]+|wire:[a-z.-]+)="[^"]*(=>|`)/i', $view)
            ->not->toContain('@script')
            ->not->toContain('$js');
    }
});
