<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\PrepareDailySalesReport;
use App\Jobs\SendLeadFollowUpReminders;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new SendLeadFollowUpReminders)->dailyAt('08:00')->withoutOverlapping();
Schedule::job(new PrepareDailySalesReport)->dailyAt('01:00')->withoutOverlapping();
