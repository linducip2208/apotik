<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pharmacy:expiry-alerts --notify')->dailyAt('06:05')->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('01:30');
