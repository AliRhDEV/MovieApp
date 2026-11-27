<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Weekly email digest (S3-39): Fridays at 10:00 Beirut time.
Schedule::command('digest:send')->weeklyOn(5, '10:00')->timezone('Asia/Beirut');
