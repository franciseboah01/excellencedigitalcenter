<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('data:purge')->dailyAt('03:00');
Schedule::command('enrollments:expire-unpaid')->hourly();
Schedule::command('files:cleanup-orphans')->weeklyOn(0, '04:00');
Schedule::command('monitor:health')->everyFiveMinutes();
