<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
| Runs from one server cron entry (every minute):
|   php artisan schedule:run
|
| - Queued jobs (e.g. push notifications for new bookings) are processed
|   every minute; on shared hosting there is no long-running worker.
| - Scheduled blog posts need no task: a post goes live automatically once
|   its publish date has passed.
*/
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=168')->daily();
