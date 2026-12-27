<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule notifications daily at 8 AM
Schedule::command('events:send-notifications')->dailyAt('08:00');

// PDPA s.9 storage limitation: purge expired SMS logs (365d), audit logs (730d), and stale sessions weekly
Schedule::command('pdpa:purge-expired')->weeklyOn(0, '02:30');
