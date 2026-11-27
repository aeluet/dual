<?php

use App\Domain\Identity\Actions\InviteUser;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

/*
| M4 / SEC-20 · ADR-0017: queued notifications and jobs are encrypted, so neither the
| invitation token nor e-mails/names are readable in `jobs` / `failed_jobs`.
*/

it('does not store the invitation token or the e-mail in clear in the jobs table', function () {
    config(['queue.default' => 'database']);
    $invitee = User::factory()->inactive()->tutor()->create(['email' => 'gonbidatua@example.com']);

    $issued = app(InviteUser::class)($invitee, User::factory()->admin()->create());
    parse_str((string) parse_url($issued->url, PHP_URL_QUERY), $query);

    $payloads = DB::table('jobs')->pluck('payload')->implode("\n");
    expect($payloads)->not->toBe('')
        ->not->toContain($query['token'])
        ->not->toContain('gonbidatua@example.com');
});

it('encrypts every queued notification and job of the domain', function () {
    $offending = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Domain'))) as $file) {
        if ($file->getExtension() !== 'php' || ! preg_match('#/(Notifications|Jobs)/#', $file->getPathname())) {
            continue;
        }
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], Str::after($file->getPathname(), app_path().'/'));
        if (class_exists($class) && is_subclass_of($class, ShouldQueue::class) && ! is_subclass_of($class, ShouldBeEncrypted::class)) {
            $offending[] = $class;
        }
    }

    expect($offending)->toBe([]);
});
