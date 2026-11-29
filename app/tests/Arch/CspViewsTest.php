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

/*
| Every app view (not only the list above): no <script>, no <style>, no inline style="".
| EXCLUDED on purpose: resources/views/pdf/** (ADR-0007). Those templates are rendered by dompdf
| into a PDF on the server and never reach a browser, so the CSP of ADR-0004 does not apply to
| them, and dompdf cannot load the Vite/Tailwind CSS: they need their own <style> block. They are
| still checked below for what matters in a PDF template: no <script>, no remote resources.
*/
it('keeps every browser view free of <script>, <style> and style="" (ADR-0004), except the PDF templates', function () {
    $offenders = [];
    $views = resource_path('views');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views)) as $file) {
        $path = $file->getPathname();
        if (! $file->isFile() || ! str_ends_with($path, '.blade.php') || str_starts_with($path, $views.'/pdf/')) {
            continue;
        }
        $code = (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents($path));
        if (preg_match('/<script\b|<style\b|\sstyle\s*=/i', $code) === 1) {
            $offenders[] = substr($path, strlen($views) + 1);
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps the PDF templates free of scripts and remote resources (ADR-0007)', function () {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views/pdf'))) as $file) {
        if (! $file->isFile()) {
            continue;
        }
        $code = (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents($file->getPathname()));

        expect($code)->not->toMatch('/<script\b/i', $file->getFilename())
            ->not->toMatch('/(src|href)\s*=\s*["\']?(https?:)?\/\//i', $file->getFilename())
            ->not->toMatch('/url\(\s*["\']?(https?:)?\/\//i', $file->getFilename());
    }
});
