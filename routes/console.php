<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically process queued jobs (like assignment submission emails) every minute via the scheduler
\Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty')
    ->everyMinute()
    ->withoutOverlapping();

// Course switch (CRM, 17 Dec 2026): move carried-over assignment files into the new course's SharePoint folder.
// Files already moved are skipped, so running often is cheap.
\Illuminate\Support\Facades\Schedule::command('submissions:move-switched-files --apply')
    ->everyTenMinutes()
    ->withoutOverlapping();
