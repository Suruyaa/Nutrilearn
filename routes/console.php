<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Plan A: Automated Background Learning + Full-Auto Quality Gate + Temp Photo Cleanup
Schedule::command('nutrilearn:learn')->dailyAt('02:00');
