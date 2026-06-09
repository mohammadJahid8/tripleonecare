<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tickets:auto-close')->dailyAt('02:00');
Schedule::command('aed:expiry-alerts')->dailyAt('07:00');
Schedule::command('aed:weekly-summary')->weeklyOn(1, '08:00');
Schedule::command('accounts:notify-reimbursements')->dailyAt('06:00');
