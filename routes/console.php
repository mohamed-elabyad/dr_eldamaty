<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:convert-booking-status-completed')->everyMinute()->withoutOverlapping();
Schedule::command('app:convert-booking-status-in-progress')->everyMinute()->withoutOverlapping();
Schedule::command('app:send-appointment-reminders')->everyMinute()->withoutOverlapping();
