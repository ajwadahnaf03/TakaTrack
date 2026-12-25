<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sprint 2 daily jobs. On a PC start them with "php artisan schedule:work".
Schedule::command('recurring:generate')->dailyAt('00:05'); // R6
Schedule::command('bills:send-reminders')->dailyAt('08:00'); // R10
