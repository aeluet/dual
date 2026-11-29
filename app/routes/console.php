<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// E7/E8 (spec §6.4)
Schedule::command('dual:task-reminders')->dailyAt('07:00')->onOneServer()->withoutOverlapping();
Schedule::command('dual:expire-invitations')->dailyAt('05:30')->onOneServer();
// E5 · RF-EXP-03 / spec §6.4: recompute placement statuses from their dates.
Schedule::command('dual:refresh-statuses')->dailyAt('06:00')->withoutOverlapping();
// E12 · RF-REF-04: reminder to the students whose monthly reflection is not submitted.
Schedule::command('dual:reflection-reminders')->monthlyOn(25, '08:00')->onOneServer()->withoutOverlapping();
// E15 · RF-RET-02/03, RF-INF-03, RF-RET-06 (ADR-0023/0024/0025). The real purge only runs with
// dual.features.purge (pending DPO); until then a monthly dry-run lists what would be deleted.
Schedule::command('dual:purge-notice')->dailyAt('04:30')->onOneServer()->withoutOverlapping();
Schedule::command('dual:purge --dry-run')->monthlyOn(1, '04:45')->onOneServer()->withoutOverlapping()->when(fn (): bool => ! config('dual.features.purge'));
Schedule::command('dual:purge')->dailyAt('04:45')->onOneServer()->withoutOverlapping()->when(fn (): bool => (bool) config('dual.features.purge'));
Schedule::command('dual:prune-report-archives')->dailyAt('04:15')->onOneServer();
Schedule::command('dual:backup-check')->weeklyOn(1, '06:30')->onOneServer();
// E16 · RF-TAR-07: weekly digest for the tutors (default Monday 07:30 Europe/Madrid, config('dual.digest')).
Schedule::command('dual:weekly-digest')
    ->weeklyOn((int) config('dual.digest.day', 1), (string) config('dual.digest.time', '07:30'))
    ->timezone((string) config('dual.digest.timezone', 'Europe/Madrid'))
    ->onOneServer()->withoutOverlapping();
// E16: delete the generated Excel exports once they expire (config('dual.exports.ttl_hours')).
Schedule::command('dual:purge-exports')->hourly()->onOneServer()->withoutOverlapping();
