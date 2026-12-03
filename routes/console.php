<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('school:send-wa-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('school:send-gtk-birthdays')
    ->dailyAt('07:00')
    ->withoutOverlapping();

Schedule::command('school:backup-cloud')
    ->dailyAt('02:00')
    ->withoutOverlapping();
