<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduling an article only records the intent; this is what makes it happen.
// Every minute, so the article goes live within a minute of its stated time.
Schedule::command('articles:publish-due')
    ->everyMinute()
    ->withoutOverlapping();
