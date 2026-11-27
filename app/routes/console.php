<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// E5 · RF-EXP-03 / spec §6.4: recompute placement statuses from their dates.
Schedule::command('dual:refresh-statuses')->dailyAt('06:00')->withoutOverlapping();
