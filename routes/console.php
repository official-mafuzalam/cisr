<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('cisrs:escalate-overdue')->hourly()->withoutOverlapping(60);
Schedule::command('cisrs:auto-close-resolved')->hourly()->withoutOverlapping(60);
